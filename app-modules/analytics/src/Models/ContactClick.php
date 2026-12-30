<?php

declare(strict_types=1);

namespace Finishing\Analytics\Models;

use Finishing\Analytics\Enums\ContactType;
use Finishing\Analytics\Enums\VisitSource;
use Illuminate\Database\Eloquent\Model;

/**
 * Somebody pressed a phone number or a WhatsApp link. Not that a call was made.
 *
 * @property int $id
 * @property ContactType $type
 * @property string|null $ip
 * @property string $path
 * @property VisitSource $source
 */
class ContactClick extends Model
{
    /** @var list<string> */
    protected $fillable = ['type', 'ip', 'path', 'source'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => ContactType::class, 'source' => VisitSource::class];
    }
}
