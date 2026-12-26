<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Settings;

use Spatie\LaravelSettings\Settings;

class AftercareSettings extends Settings
{
    /** The company's own "write a review" link from Google Business Profile. */
    public ?string $review_url;

    public int $review_after_days;

    /**
     * Checks worth doing every so often. None until the owner lists the ones the company really offers.
     *
     * @phpstan-var list<array{key: string, name: string, months: int}>
     */
    public array $checks;

    public static function group(): string
    {
        return 'aftercare';
    }
}
