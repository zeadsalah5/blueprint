<?php

declare(strict_types=1);

namespace Finishing\Analytics\Filament\Resources\Widgets;

use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Finishing\Analytics\Actions\SummariseVisits;
use Finishing\Analytics\Enums\ContactType;
use Finishing\Analytics\Enums\VisitSource;
use Finishing\Analytics\Filament\Resources\VisitResource;

/** The channels count people only. Bots are in the first figure, beside the people. */
class VisitStats extends StatsOverviewWidget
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
        return ['default' => 1, 'sm' => 2, 'xl' => 4];
    }

    /** @return list<Stat> */
    protected function getStats(): array
    {
        $sum = app(SummariseVisits::class)->handle();
        $calls = $sum->adClicks[ContactType::Phone->value] ?? 0;
        $chats = $sum->adClicks[ContactType::Whatsapp->value] ?? 0;

        return [
            Stat::make('زيارات النهارده', number_format($sum->today()))
                ->description('بشر: '.number_format($sum->today() - $sum->botsToday).' · بوت: '.number_format($sum->botsToday))
                ->descriptionIcon(Heroicon::OutlinedEye)->color('warning')->chart(array_map(floatval(...), $sum->daily)),
            Stat::make('زوّار مميزين النهارده (IP)', number_format($sum->addressesToday))
                ->description('عدد عناوين الـIP المختلفة النهارده')
                ->descriptionIcon(Heroicon::OutlinedUserGroup)->color('info'),
            Stat::make('من إعلانات Google (7 أيام)', number_format($sum->peopleFrom(VisitSource::Ads)))
                ->description("اتصالات من الإعلان: {$calls} · واتساب: {$chats}")
                ->descriptionIcon(Heroicon::OutlinedMegaphone)->color('danger'),
            Stat::make('من محركات البحث (7 أيام)', number_format($sum->peopleFrom(VisitSource::Search)))
                ->description('Google / Bing / غيرهم')
                ->descriptionIcon(Heroicon::OutlinedMagnifyingGlass)->color('info'),
            Stat::make('من أدوات AI (7 أيام)', number_format($sum->peopleFrom(VisitSource::Ai)))
                ->description('زوّار جايين من شات AI · زواحف: '.number_format($sum->aiCrawls))
                ->descriptionIcon(Heroicon::OutlinedSparkles)->color('success'),
            Stat::make('من سوشيال ميديا (7 أيام)', number_format($sum->peopleFrom(VisitSource::Social)))
                ->description('Facebook / Instagram / غيرهم')
                ->descriptionIcon(Heroicon::OutlinedShare)->color('primary'),
            Stat::make('من مواقع تانية (7 أيام)', number_format($sum->peopleFrom(VisitSource::Site)))
                ->description('مواقع حاطة لينك للموقع')
                ->descriptionIcon(Heroicon::OutlinedLink)->color('primary'),
        ];
    }
}
