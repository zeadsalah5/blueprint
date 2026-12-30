<?php

declare(strict_types=1);

namespace Finishing\Analytics\Models;

use Finishing\Analytics\Database\Factories\VisitFactory;
use Finishing\Analytics\Enums\VisitSource;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One page view on the public site.
 *
 * @property int $id
 * @property string|null $ip
 * @property string $path
 * @property VisitSource $source
 * @property string|null $source_name
 * @property bool $is_bot
 * @property string|null $agent
 * @property string|null $device
 * @property string|null $referrer_host
 */
class Visit extends Model
{
    /** @use HasFactory<VisitFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['ip', 'path', 'source', 'source_name', 'is_bot', 'agent', 'device', 'referrer_host'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['source' => VisitSource::class, 'is_bot' => 'boolean'];
    }

    protected static function newFactory(): VisitFactory
    {
        return VisitFactory::new();
    }
}
