<?php

declare(strict_types=1);

namespace Finishing\Pricing\Settings;

use Finishing\Core\Data\FaqData;
use Finishing\Core\Support\LocalisedList;
use Spatie\LaravelSettings\Settings;

/** The words around the prices. The prices themselves are `price_rules`. */
class PricingSettings extends Settings
{
    /** The service whose metre price opens /prices. Null picks the first one priced by the metre. */
    public ?int $headline_service_id;

    /**
     * Rows of `question_ar`, `answer_ar`, `question_en`, `answer_en`.
     *
     * `@phpstan-var`: the settings package reads `@var` and cannot cast a
     * nested array type.
     *
     * @phpstan-var array<int, array<string, string|null>>
     */
    public array $faqs;

    public static function group(): string
    {
        return 'pricing';
    }

    /**
     * @return list<FaqData>
     */
    public function faqs(string $locale): array
    {
        return LocalisedList::faqs($this->faqs, $locale);
    }
}
