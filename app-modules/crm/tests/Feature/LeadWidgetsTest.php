<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Catalog\Models\ServiceCategory;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Filament\Widgets\LeadBreakdownWidget;
use Finishing\Crm\Filament\Widgets\LeadFunnelWidget;
use Finishing\Crm\Models\Lead;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }
});

/**
 * The private query behind the breakdown, as `dimension|label|total` strings.
 *
 * @return list<string>
 */
function breakdownRows(): array
{
    $widget = new LeadBreakdownWidget;
    $method = new ReflectionMethod($widget, 'breakdownQuery');
    $method->setAccessible(true);

    return $method->invoke($widget)->get()
        ->map(static fn (mixed $row): string => $row->getAttribute('dimension').'|'.$row->getAttribute('label').'|'.$row->getAttribute('total'))
        ->all();
}

/**
 * The funnel's stats.
 *
 * @return array<string, string>
 */
function funnelStats(): array
{
    $widget = new LeadFunnelWidget;
    $method = new ReflectionMethod($widget, 'getStats');
    $method->setAccessible(true);

    $out = [];
    foreach ($method->invoke($widget) as $stat) {
        $out[$stat->getLabel()] = $stat->getValue();
    }

    return $out;
}

it('counts the funnel for a manager', function (): void {
    actingAs(User::factory()->role(StaffRole::SalesManager)->create());

    Lead::factory()->count(3)->create();
    Lead::factory()->status(LeadStatus::Won)->create();
    Lead::factory()->lost()->create();

    $stats = funnelStats();

    expect($stats['إجمالي الطلبات'])->toBe('5')
        ->and($stats['قيد المتابعة'])->toBe('3')
        ->and($stats['تم التعاقد'])->toBe('1');
});

it('shows no conversion rate until something has closed', function (): void {
    actingAs(User::factory()->role(StaffRole::SalesManager)->create());

    Lead::factory()->count(2)->create();

    // A percentage of nothing is a number that looks like information, and 0%
    // on a new installation reads as failure rather than "no data yet".
    expect(funnelStats())->not->toHaveKey('نسبة التعاقد');

    Lead::factory()->status(LeadStatus::Won)->create();

    expect(funnelStats())->toHaveKey('نسبة التعاقد');
});

it('counts only an agent own leads in their funnel', function (): void {
    $mine = User::factory()->role(StaffRole::SalesAgent)->create();
    $theirs = User::factory()->role(StaffRole::SalesAgent)->create();

    Lead::factory()->count(2)->assignedTo($mine->id)->create();
    Lead::factory()->count(5)->assignedTo($theirs->id)->create();

    actingAs($mine);

    // The dashboard and the list must not disagree about what "my leads"
    // means, which is why both go through the resource's query.
    expect(funnelStats()['إجمالي الطلبات'])->toBe('2');
});

it('breaks leads down by source, service and area in one ranked list', function (): void {
    actingAs(User::factory()->role(StaffRole::SalesManager)->create());

    $category = ServiceCategory::factory()->published()->create();
    $service = Service::factory()->published()->create([
        'slug' => 'apartment-finishing',
        'service_category_id' => $category->id,
    ]);
    $area = Area::factory()->active()->create(['slug' => 'maadi']);

    Lead::factory()->count(2)->source(LeadSource::Quote)->create([
        'service_id' => $service->id,
        'area_id' => $area->id,
    ]);
    Lead::factory()->source(LeadSource::Contact)->create(['area_id' => $area->id]);

    $rows = breakdownRows();

    expect($rows)->toContain('المصدر|quote|2')
        ->and($rows)->toContain('المصدر|contact|1')
        ->and($rows)->toContain('الخدمة|apartment-finishing|2')
        ->and($rows)->toContain('المنطقة|maadi|3');
});

it('invents no row for a service or area with no leads', function (): void {
    actingAs(User::factory()->role(StaffRole::SalesManager)->create());

    $category = ServiceCategory::factory()->published()->create();
    Service::factory()->published()->create([
        'slug' => 'untouched-service',
        'service_category_id' => $category->id,
    ]);
    Area::factory()->active()->create(['slug' => 'untouched-area']);

    Lead::factory()->create();

    $rows = implode("\n", breakdownRows());

    // An empty row reads as a measured zero when it is "nothing yet", and the
    // brand rules are explicit about not presenting absence as data.
    expect($rows)->not->toContain('untouched-service')
        ->and($rows)->not->toContain('untouched-area');
});

it('keeps the widgets away from staff with no sales role', function (): void {
    actingAs(User::factory()->role(StaffRole::ContentEditor)->create());

    expect(LeadFunnelWidget::canView())->toBeFalse()
        ->and(LeadBreakdownWidget::canView())->toBeFalse();

    actingAs(User::factory()->role(StaffRole::SalesAgent)->create());

    // An agent sees their own funnel but not the company-wide breakdown.
    expect(LeadFunnelWidget::canView())->toBeTrue()
        ->and(LeadBreakdownWidget::canView())->toBeFalse();
});
