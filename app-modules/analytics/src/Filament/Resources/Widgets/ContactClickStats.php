<?php

declare(strict_types=1);

namespace Finishing\Analytics\Filament\Resources\Widgets;

use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Finishing\Analytics\Actions\SummariseVisits;
use Finishing\Analytics\Enums\ContactType;
use Finishing\Analytics\Filament\Resources\VisitResource;

/** Presses, which is all a website can see: not whether the call went through. */
class ContactClickStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '60s';

    /** @var int|string|array<string, int|null> */
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return VisitResource::canAccess();
    }

    /** @return array<string, int> */
    protected function getColumns(): array
    {
        return ['default' => 1, 'sm' => 2];
    }

    /** @return list<Stat> */
    protected function getStats(): array
    {
        $sum = app(SummariseVisits::class)->handle();

        return [
            Stat::make('اتصالات (ضغط «اتصل») النهارده', number_format($sum->clicksToday(ContactType::Phone)))
                ->description('آخر 7 أيام: '.number_format($sum->clicksThisWeek(ContactType::Phone)))
                ->descriptionIcon(Heroicon::OutlinedPhone)->color('success')
                ->chart(array_map(floatval(...), $sum->clicks[ContactType::Phone->value])),
            Stat::make('رسايل واتساب (ضغط «واتساب») النهارده', number_format($sum->clicksToday(ContactType::Whatsapp)))
                ->description('آخر 7 أيام: '.number_format($sum->clicksThisWeek(ContactType::Whatsapp)))
                ->descriptionIcon(Heroicon::OutlinedChatBubbleLeftRight)->color('warning')
                ->chart(array_map(floatval(...), $sum->clicks[ContactType::Whatsapp->value])),
        ];
    }
}
