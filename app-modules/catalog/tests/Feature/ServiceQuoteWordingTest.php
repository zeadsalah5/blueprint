<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Service;
use Finishing\Core\Models\Faq;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** The migration has already run on an empty database, so it is run again over content. */
function runQuoteWording(string $direction): void
{
    /** @var Migration $migration */
    $migration = require dirname(__DIR__, 2).'/database/migrations/2026_12_31_000600_settle_what_service_quotes_include.php';

    /** @var callable(): void $run */
    $run = [$migration, $direction];
    $run();
}

/** A line of the service's checklist, as stored. */
function checklistLine(Service $service, int $index): mixed
{
    return data_get($service->refresh()->body, "0.data.items.{$index}.text.ar");
}

it('settles what a quote includes, and leaves reworded text alone', function (): void {
    $item = static fn (string $text): array => ['text' => ['ar' => $text, 'en' => null]];

    $service = Service::factory()->create([
        'slug' => 'marble-granite',
        'body' => [['type' => 'checklist', 'data' => ['items' => [
            $item('التنظيف والتلميع — حسب المكتوب في عرض السعر.'),
            $item('الحماية بعد التركيب — تغطية أثناء باقي الشغل.'),
        ]]]],
    ]);
    // The same sentence on another service is not the one the owner ruled on.
    $other = Service::factory()->create([
        'slug' => 'kitchens',
        'body' => [['type' => 'checklist', 'data' => ['items' => [$item('التنظيف والتلميع — حسب المكتوب في عرض السعر.')]]]],
    ]);
    $old = 'التكسير والإزالة، وتغيير المناسيب، والتلميع النهائي لو مطلوب، والحماية بعد التركيب، وقطع خاصة زي الأحواض.';
    $faq = Faq::factory()->create(['answer' => ['ar' => $old, 'en' => 'Kept.']]);
    $edited = Faq::factory()->create(['answer' => ['ar' => $old.' وكلمة من المحرر.']]);

    runQuoteWording('up');

    expect(checklistLine($service, 0))->toBe('التنظيف بعد التركيب — والتلميع النهائي بند منفصل لو طلبته.')
        ->and(checklistLine($service, 1))->toBe('الحماية بعد التركيب — تغطية أثناء باقي الشغل.')
        ->and(checklistLine($other, 0))->toBe('التنظيف والتلميع — حسب المكتوب في عرض السعر.')
        ->and($faq->refresh()->getTranslation('answer', 'ar'))->not->toContain('الحماية')
        ->and($faq->getTranslation('answer', 'en'))->toBe('Kept.')
        ->and($edited->refresh()->getTranslation('answer', 'ar'))->toContain('الحماية');

    runQuoteWording('down');

    expect($faq->refresh()->getTranslation('answer', 'ar'))->toBe($old);
});
