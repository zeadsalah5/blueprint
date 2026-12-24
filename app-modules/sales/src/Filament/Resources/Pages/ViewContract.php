<?php

declare(strict_types=1);

namespace Finishing\Sales\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Finishing\Sales\Actions\RenderContractPdf;
use Finishing\Sales\Filament\Resources\ContractResource;
use Finishing\Sales\Models\Contract;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewContract extends ViewRecord
{
    protected static string $resource = ContractResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')->label('تنزيل PDF')->icon('heroicon-o-arrow-down-tray')
                ->action(static fn (Contract $record): StreamedResponse => response()->streamDownload(
                    static function () use ($record): void {
                        echo app(RenderContractPdf::class)->handle($record);
                    },
                    RenderContractPdf::fileName($record),
                    ['Content-Type' => 'application/pdf'],
                )),
        ];
    }
}
