<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\Support;

use Filament\Tables\Columns\TextColumn;
use Finishing\Core\ValueObjects\Money;
use Finishing\Projects\Enums\MilestoneState;
use Finishing\Projects\Models\PaymentMilestone;
use Finishing\Projects\Models\PaymentRequest;

final class PaymentColumns
{
    public static function money(string $name, string $label): TextColumn
    {
        return TextColumn::make($name)->label($label)->formatStateUsing(static fn (int $state): string => Money::fromPiasters($state)->format());
    }

    /**
     * @return array<int, TextColumn>
     */
    public static function milestone(): array
    {
        return [
            TextColumn::make('name')->label('الدفعة')->wrap()->weight('bold')
                ->description(static fn (PaymentMilestone $record): ?string => $record->is_extra ? 'شغل زيادة' : null),
            self::money('amount', 'المبلغ')
                ->description(static fn (PaymentMilestone $record): ?string => self::left($record->request)),
            TextColumn::make('state')->label('الحالة')->badge()->state(static fn (PaymentMilestone $record): MilestoneState => $record->state())
                ->formatStateUsing(static fn (MilestoneState $state): string => $state->label())
                ->color(static fn (MilestoneState $state): string => $state->color())
                ->description(static fn (PaymentMilestone $record): ?string => $record->request?->hasProofWaiting() ? 'صورة مستنية مراجعة' : null),
            TextColumn::make('request.reference')->label('المطالبة')->placeholder('—')->copyable()
                ->description(static fn (PaymentMilestone $record): ?string => $record->request === null ? null : 'آخر ميعاد '.$record->request->due_on->toDateString()),
        ];
    }

    /** Only where part of it was paid. Otherwise the amount and the state say it all. */
    private static function left(?PaymentRequest $request): ?string
    {
        return $request !== null && $request->paid() > 0 && $request->outstanding() > 0
            ? 'الباقي '.Money::fromPiasters($request->outstanding())->format()
            : null;
    }
}
