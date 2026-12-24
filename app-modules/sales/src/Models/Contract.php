<?php

declare(strict_types=1);

namespace Finishing\Sales\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Identity\Models\Customer;
use Finishing\Sales\Enums\ContractStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * What the customer signs. The terms are written once and never edited: a
 * change is a new version of the quotation, and so a new contract.
 *
 * @property int $id
 * @property string $ulid
 * @property string $reference
 * @property int $quotation_id
 * @property int $quotation_version_id
 * @property ContractStatus $status
 * @property string $customer_name
 * @property string $customer_phone
 * @property string $customer_email
 * @property string $body
 * @property int $total
 * @property string $fingerprint
 * @property Carbon $expires_at
 * @property Carbon|null $signed_at
 * @property int|null $customer_id
 * @property bool $email_taken
 * @property string|null $pdf_path
 * @property Carbon $created_at
 * @property-read Quotation $quotation
 * @property-read QuotationVersion $version
 * @property-read QuotationResponse $response
 * @property-read ContractSignature|null $signature
 */
class Contract extends Model
{
    use HasUlid;
    use SoftDeletes;

    private const array TERMS = [
        'quotation_id', 'quotation_version_id', 'quotation_response_id', 'customer_name',
        'customer_phone', 'customer_email', 'body', 'total', 'fingerprint',
    ];

    /** @var list<string> */
    protected $fillable = [
        'reference', 'quotation_id', 'quotation_version_id', 'quotation_response_id', 'status',
        'customer_name', 'customer_phone', 'customer_email', 'body', 'total', 'fingerprint',
        'expires_at', 'signed_at', 'customer_id', 'email_taken', 'pdf_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ContractStatus::class,
            'total' => 'integer',
            'expires_at' => 'datetime',
            'signed_at' => 'datetime',
            'email_taken' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (self $contract): void {
            // An unissued contract is still being written inside IssueContract.
            if ($contract->getOriginal('fingerprint') !== '' && $contract->isDirty(self::TERMS)) {
                throw new LogicException('The terms of a contract are never edited.');
            }
        });

        static::deleting(static function (self $contract): void {
            if ($contract->status === ContractStatus::Signed) {
                throw new LogicException('A signed contract is never deleted.');
            }
        });
    }

    public function isExpired(): bool
    {
        return $this->status === ContractStatus::AwaitingSignature && $this->expires_at->isPast();
    }

    /**
     * @return BelongsTo<Quotation, $this>
     */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class)->withTrashed();
    }

    /**
     * @return BelongsTo<QuotationVersion, $this>
     */
    public function version(): BelongsTo
    {
        return $this->belongsTo(QuotationVersion::class, 'quotation_version_id');
    }

    /**
     * @return BelongsTo<QuotationResponse, $this>
     */
    public function response(): BelongsTo
    {
        return $this->belongsTo(QuotationResponse::class, 'quotation_response_id');
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /**
     * The payments that were signed, which the fingerprint covers.
     *
     * @return HasMany<ContractMilestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->payments()->whereNull('addendum_id');
    }

    /**
     * Every payment due: what was signed, then the approved extras.
     *
     * @return HasMany<ContractMilestone, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(ContractMilestone::class)->orderBy('sort');
    }

    /**
     * @return HasMany<ContractAddendum, $this>
     */
    public function addenda(): HasMany
    {
        return $this->hasMany(ContractAddendum::class);
    }

    /**
     * @return HasOne<ContractSignature, $this>
     */
    public function signature(): HasOne
    {
        return $this->hasOne(ContractSignature::class);
    }

    /**
     * @return HasMany<SignatureCode, $this>
     */
    public function codes(): HasMany
    {
        return $this->hasMany(SignatureCode::class);
    }

    /**
     * @param  Builder<Contract>  $query
     * @return Builder<Contract>
     */
    public function scopeInForce(Builder $query): Builder
    {
        return $query->where('status', '!=', ContractStatus::Void);
    }
}
