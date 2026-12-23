<?php

declare(strict_types=1);

namespace Finishing\Crm\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Crm\Database\Factories\LeadNoteFactory;
use Finishing\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * What a person wrote about a lead.
 *
 * Separate from the activity log, which records what the *system* did. "Rang
 * at 6, asked us to call back after Friday" is not a state change and has no
 * schema; squeezing it into the log's properties bag would make both harder
 * to read. The lead's timeline renders the two interleaved.
 *
 * @property int $id
 * @property string $ulid
 * @property int $lead_id
 * @property int|null $user_id
 * @property string $body
 * @property Carbon|null $created_at
 */
class LeadNote extends Model
{
    /** @use HasFactory<LeadNoteFactory> */
    use HasFactory;

    use HasUlid;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['lead_id', 'user_id', 'body'];

    protected static function newFactory(): LeadNoteFactory
    {
        return LeadNoteFactory::new();
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
