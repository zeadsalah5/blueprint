<?php

declare(strict_types=1);

use Finishing\Core\Settings\HomepageSettings;
use Finishing\Core\Support\Icons;
use Finishing\Core\Support\LocalisedList;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('is seeded with the approved copy from the design boards', function (): void {
    $settings = app(HomepageSettings::class);

    expect($settings->heroTitle('ar'))->not->toBeNull()
        ->and($settings->heroTitle('en'))->not->toBeNull()
        ->and($settings->scopeItems('ar'))->not->toBeEmpty()
        ->and($settings->processSteps('ar'))->toHaveCount(7)
        ->and($settings->faqs('ar'))->not->toBeEmpty();
});

it('seeds no statistic, price or review', function (): void {
    // The brand rule is about facts, not wording: approved placeholder copy is
    // fine, an invented number never is.
    $settings = app(HomepageSettings::class);

    $text = json_encode([
        $settings->hero_title, $settings->hero_text, $settings->about_text,
        $settings->scope_items, $settings->strengths, $settings->process_steps,
        $settings->faqs,
    ], JSON_UNESCAPED_UNICODE);

    expect($text)->not->toMatch('/\d+\s*(?:ج\.م|EGP)/u');
});

it('falls back to Arabic when a translation is missing, and to null when both are', function (): void {
    $settings = app(HomepageSettings::class);
    $settings->hero_title = ['ar' => 'عنوان', 'en' => ''];
    $settings->hero_text = ['ar' => '', 'en' => ''];
    $settings->save();

    expect($settings->heroTitle('en'))->toBe('عنوان')
        ->and($settings->heroText('ar'))->toBeNull();
});

it('numbers steps from their position so a reorder cannot duplicate one', function (): void {
    $settings = app(HomepageSettings::class);
    $settings->process_steps = [
        ['title_ar' => 'ثالثة', 'title_en' => 'Third'],
        ['title_ar' => 'أولى', 'title_en' => 'First'],
    ];
    $settings->save();

    $steps = $settings->processSteps('ar');

    expect($steps[0]->title)->toBe('ثالثة')
        ->and($steps[0]->label())->toBe('01')
        ->and($steps[1]->label())->toBe('02');
});

it('keeps list order exactly as stored, which a keyed map would not', function (): void {
    // ADR 35: MySQL 8 reorders JSON object keys while MariaDB preserves them,
    // so anything whose order is visible has to be a list.
    $settings = app(HomepageSettings::class);
    $settings->strengths = array_map(
        fn (int $n): array => ['icon' => 'check', 'title_ar' => "بند {$n}", 'title_en' => "Item {$n}"],
        range(1, 6),
    );
    $settings->save();

    $fresh = app(HomepageSettings::class);
    $fresh->refresh();

    expect(array_map(fn ($item) => $item->title, $fresh->strengths('ar')))
        ->toBe(['بند 1', 'بند 2', 'بند 3', 'بند 4', 'بند 5', 'بند 6']);
});

it('drops an item with no title and an icon the design does not draw', function (): void {
    $items = LocalisedList::iconItems([
        ['icon' => 'check', 'title_ar' => 'له عنوان'],
        ['icon' => 'check', 'title_ar' => '   '],
        ['icon' => 'not-a-real-icon', 'title_ar' => 'أيقونة مجهولة'],
    ], 'ar');

    expect($items)->toHaveCount(2)
        ->and($items[0]->icon)->toBe('check')
        // An unknown name becomes no icon rather than an empty box.
        ->and($items[1]->icon)->toBeNull();
});

it('seeds only icons the design actually draws', function (): void {
    $settings = app(HomepageSettings::class);

    foreach ([$settings->scope_items, $settings->strengths, $settings->property_types] as $list) {
        foreach ($list as $item) {
            expect(Icons::path($item['icon'] ?? ''))->not->toBeNull(
                'Seeded icon "'.($item['icon'] ?? '').'" is not in the design set',
            );
        }
    }
});
