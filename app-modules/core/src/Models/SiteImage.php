<?php

declare(strict_types=1);

namespace Finishing\Core\Models;

use Finishing\Core\Concerns\HasImageConversions;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Contracts\HasPublicImages;
use Illuminate\Database\Eloquent\Model;

/**
 * Holds the images of a page that is settings and not a record. A settings
 * class cannot own media, and without media there is no AVIF, no srcset and
 * nowhere to describe the image.
 *
 * @property int $id
 * @property string $ulid
 * @property string $key
 */
class SiteImage extends Model implements HasPublicImages
{
    use HasImageConversions;
    use HasUlid;

    public const string HOMEPAGE = 'homepage';

    public const string HERO_MAIN = 'hero-main';

    public const string HERO_SIDE = 'hero-side';

    public const string HERO_SIDE_TWO = 'hero-side-2';

    public const string ABOUT_MAIN = 'about-main';

    public const string ABOUT_SIDE = 'about-side';

    /** The hero of the services index. */
    public const string SERVICES_MAIN = 'services-main';

    /** Beside the second group of services on that page. */
    public const string SERVICES_ROWS = 'services-rows';

    /** Under the heading of its fifth group. */
    public const string SERVICES_SPLIT = 'services-split';

    /** Beside the stages of the work, on every service with no image of its own there. */
    public const string STAGES = 'stages';

    /** @var list<string> */
    protected $fillable = ['key'];

    /** The homepage's picture also stands for the pages that have none of their own. */
    public function shareImageCollection(): string
    {
        return self::HERO_MAIN;
    }

    public function registerMediaCollections(): void
    {
        $collections = [
            self::HERO_MAIN, self::HERO_SIDE, self::HERO_SIDE_TWO,
            self::ABOUT_MAIN, self::ABOUT_SIDE,
            self::SERVICES_MAIN, self::SERVICES_ROWS, self::SERVICES_SPLIT,
            self::STAGES,
        ];

        foreach ($collections as $collection) {
            $this->addMediaCollection($collection)->singleFile();
        }
    }
}
