<?php

declare(strict_types=1);

use App\Http\Controllers\PublicSite\CostAuditorController;
use Finishing\Catalog\Enums\AreaLevel;
use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Enums\QualityTier;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Core\Support\Locales;
use Finishing\Pricing\Enums\AuditLocation;
use Finishing\Pricing\Enums\AuditTier;
use Finishing\Pricing\Enums\QuoteRisk;
use Finishing\Pricing\Enums\UnitState;
use Finishing\Sales\Enums\ContractProblem;
use Finishing\Sales\Enums\QuotationProblem;

/**
 * "No text is hard-coded in Blade; all UI strings are in lang/ar.json and
 * lang/en.json" is an acceptance criterion of this phase, and eyeballing a
 * hundred templates does not enforce it. This does.
 *
 * It reads every `__()` and `trans_choice()` call in the views, the app and
 * the modules, and fails if any key is missing from either file — so adding a
 * string to a template without translating it breaks the build rather than
 * shipping an untranslated page.
 */
function translationKeysInSource(): array
{
    $keys = [];

    foreach ([base_path('resources/views'), base_path('app'), base_path('app-modules')] as $root) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

        foreach ($files as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            if (str_contains($file->getPathname(), DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR)) {
                continue;
            }

            $source = (string) file_get_contents($file->getPathname());

            // Only a key given whole as a literal: `__('a.'.$value)` is a
            // dynamic key no static scan can resolve, and the families those
            // build are asserted explicitly below instead.
            preg_match_all("/(?:__|trans_choice)\(\s*'([^']+)'\s*[,)]/", $source, $matches);

            foreach ($matches[1] as $key) {
                $keys[$key] = true;
            }
        }
    }

    return array_keys($keys);
}

/**
 * @return array<string, string>
 */
function translationFile(string $locale): array
{
    $decoded = json_decode((string) file_get_contents(base_path("lang/{$locale}.json")), true);

    expect($decoded)->toBeArray();

    /** @var array<string, string> $decoded */
    return $decoded;
}

it('has every translation key used in source present in both language files', function (): void {
    $used = translationKeysInSource();

    expect($used)->not->toBeEmpty();

    foreach (Locales::SUPPORTED as $locale) {
        $available = translationFile($locale);
        $missing = array_values(array_diff($used, array_keys($available)));

        expect($missing)->toBe([], "Missing from lang/{$locale}.json: ".implode(', ', $missing));
    }
});

it('keeps the two language files in step', function (): void {
    $ar = array_keys(translationFile('ar'));
    $en = array_keys(translationFile('en'));

    sort($ar);
    sort($en);

    expect($ar)->toBe($en);
});

/**
 * The keys that are built at runtime from an enum case or a settings key.
 * They cannot be found by scanning, so the families are listed here: a new
 * enum case with no wording fails this rather than rendering a raw key.
 */
it('has wording for every key the code builds at runtime', function (): void {
    $expected = [];

    foreach (AreaLevel::cases() as $case) {
        $expected[] = 'areaLevel.'.$case->value;
    }

    foreach (QualityTier::cases() as $case) {
        $expected[] = 'qualityTier.'.$case->value;
    }

    foreach (PriceUnit::cases() as $case) {
        $expected[] = 'priceUnit.'.$case->value;
    }

    foreach (['quotation' => QuotationProblem::cases(), 'contract' => ContractProblem::cases()] as $family => $problems) {
        foreach ($problems as $problem) {
            $expected[] = "{$family}.problem.{$problem->value}";
        }
    }

    foreach (CompanySettings::STAT_KEYS as $key) {
        $expected[] = "stats.{$key}.label";
        $expected[] = "stats.{$key}.note";
    }

    foreach (CompanySettings::DAY_KEYS as $day) {
        $expected[] = "days.{$day}";
    }

    foreach (['state' => UnitState::cases(), 'stateD' => UnitState::cases(), 'tier' => AuditTier::cases(), 'risk' => QuoteRisk::cases(), 'riskMsg' => QuoteRisk::cases(), 'place' => AuditLocation::cases()] as $family => $cases) {
        foreach ($cases as $case) {
            $expected[] = "auditor.{$family}.{$case->value}";
        }
    }

    foreach (['plaster', 'electric', 'flooring', 'painting', 'gypsum', 'bathrooms', 'kitchen', 'doors', 'ac', 'waterproofing', 'hauling', 'extraElectric', 'aluminum', 'design', 'accessories'] as $item) {
        $expected[] = 'auditor.item.'.$item;
    }

    foreach (range(1, CostAuditorController::FAQS) as $n) {
        array_push($expected, "auditor.faq.{$n}.q", "auditor.faq.{$n}.a");
    }

    foreach (Locales::SUPPORTED as $locale) {
        $available = array_keys(translationFile($locale));
        $missing = array_values(array_diff($expected, $available));

        expect($missing)->toBe([], "Missing from lang/{$locale}.json: ".implode(', ', $missing));
    }
});

it('has no blank translation', function (): void {
    foreach (Locales::SUPPORTED as $locale) {
        foreach (translationFile($locale) as $key => $value) {
            expect(trim($value))->not->toBe('', "lang/{$locale}.json: {$key} is blank");
        }
    }
});
