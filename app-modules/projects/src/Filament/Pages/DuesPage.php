<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Finishing\Projects\Enums\ProofStatus;
use Finishing\Projects\Filament\Dues\OwedWidget;
use Finishing\Projects\Filament\Dues\ProofsWidget;
use Finishing\Projects\Filament\Dues\ReadyWidget;
use Finishing\Projects\Filament\Support\PaymentActions;
use Finishing\Projects\Models\PaymentProof;
use UnitEnum;

/** Finance's desk: proofs to check, payments to ask for, and who still owes. */
class DuesPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'المبيعات';

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'dues';

    protected static ?string $title = 'المستحقات';

    public static function canAccess(): bool
    {
        return PaymentActions::mayCollect();
    }

    public static function getNavigationBadge(): ?string
    {
        $waiting = PaymentProof::query()->where('status', ProofStatus::Waiting)->count();

        return $waiting > 0 ? (string) $waiting : null;
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'صور تحويل مستنية مراجعة';
    }

    protected function getHeaderWidgets(): array
    {
        return [ProofsWidget::class, ReadyWidget::class, OwedWidget::class];
    }

    public function getHeaderWidgetsColumns(): int
    {
        return 1;
    }
}
