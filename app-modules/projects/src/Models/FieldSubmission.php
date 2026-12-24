<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Projects\Enums\SubmissionKind;
use Illuminate\Database\Eloquent\Model;

/**
 * A receipt: this submission has been recorded, do not record it again.
 *
 * @property int $id
 * @property string $client_id
 * @property int $user_id
 * @property SubmissionKind $kind
 */
class FieldSubmission extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['client_id', 'user_id', 'kind'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => SubmissionKind::class];
    }
}
