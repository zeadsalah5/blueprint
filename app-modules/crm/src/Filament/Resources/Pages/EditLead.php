<?php

declare(strict_types=1);

namespace Finishing\Crm\Filament\Resources\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Finishing\Crm\Actions\BookSiteVisit;
use Finishing\Crm\Actions\ReleaseSiteVisit;
use Finishing\Crm\Contracts\LeadEstimates;
use Finishing\Crm\Contracts\LeadQuotations;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Filament\Resources\LeadResource;
use Finishing\Crm\Models\EngineerSlot;
use Finishing\Crm\Models\Lead;
use Illuminate\Support\Facades\Auth;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EditLead extends EditRecord
{
    protected static string $resource = LeadResource::class;

    /**
     * The budget is a Money object, which Livewire cannot carry between
     * requests, so every lead that had one was a 500 here. It is shown as text
     * and never edited, so the form does not need it.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        unset($data['budget_min'], $data['budget_max']);

        return $data;
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->bookVisitAction(),
            $this->cancelVisitAction(),
            $this->quotationAction(),
            $this->estimatePdfAction(),
            DeleteAction::make(),
        ];
    }

    /**
     * Books one of the free windows from the engineers' calendar.
     *
     * The options are the engineer's actual free windows, narrowed to the
     * lead's area, rather than a date field: a coordinator picking a time an
     * engineer is already booked for is the mistake this screen exists to
     * stop.
     */
    private function bookVisitAction(): Action
    {
        return Action::make('bookVisit')
            ->label('احجز معاينة')
            ->icon('heroicon-o-calendar-days')
            ->visible(fn (): bool => $this->currentSlot() === null)
            ->schema([
                Select::make('slot')
                    ->label('الموعد المتاح')
                    ->options(fn (): array => $this->slotOptions())
                    ->required()
                    ->searchable()
                    ->helperText('المواعيد المتاحة لمنطقة الطلب، بتوقيت القاهرة.'),
            ])
            ->action(function (array $data): void {
                /** @var Lead $lead */
                $lead = $this->getRecord();

                $slot = EngineerSlot::query()->find($data['slot']);

                if (! $slot instanceof EngineerSlot) {
                    Notification::make()->danger()->title('الموعد ده مابقاش موجود.')->send();

                    return;
                }

                try {
                    $booked = app(BookSiteVisit::class)->handle($lead, $slot);
                } catch (RuntimeException) {
                    Notification::make()->danger()->title('الموعد ده اتحجز أو وقته فات — اختار موعد تاني.')->send();

                    return;
                }

                $when = $booked->starts_at->timezone('Africa/Cairo')->translatedFormat('j F — g:i a');

                // Said plainly when the customer could not be reached, because
                // the coordinator is the fallback: there is no WhatsApp driver
                // until phase 13, so a lead with no email is nobody's problem
                // unless somebody is told.
                $lead->email === null || $lead->email === ''
                    ? Notification::make()
                        ->warning()
                        ->title("اتحجز {$when}")
                        ->body('مفيش إيميل للعميل — كلّمه بنفسك لتأكيد الموعد.')
                        ->persistent()
                        ->send()
                    : Notification::make()
                        ->success()
                        ->title("اتحجز {$when}")
                        ->body('اتبعت تأكيد للعميل.')
                        ->send();

                $this->refreshFormData(['status']);
            });
    }

    /** Opens the lead's quotation, or starts one once a visit is booked. */
    private function quotationAction(): Action
    {
        $lead = fn (): int => (int) $this->getRecord()->getKey();

        return Action::make('quotation')
            ->label(static fn (): string => app(LeadQuotations::class)->url($lead()) === null ? 'عرض سعر جديد' : 'عرض السعر')
            ->icon('heroicon-o-document-text')
            ->visible(function () use ($lead): bool {
                /** @var Lead $record */
                $record = $this->getRecord();
                $quotations = app(LeadQuotations::class);

                return $quotations->isAvailable()
                    && ($quotations->url($lead()) !== null || in_array($record->status, [LeadStatus::VisitBooked, LeadStatus::Quoted], true));
            })
            ->action(function () use ($lead): void {
                $quotations = app(LeadQuotations::class);
                $url = $quotations->url($lead()) ?? $quotations->start($lead(), Auth::id() === null ? null : (int) Auth::id());

                $url === null
                    ? Notification::make()->danger()->title('عرض السعر بيتعمل بعد حجز المعاينة.')->send()
                    : $this->redirect($url);
            });
    }

    private function estimatePdfAction(): Action
    {
        $lead = fn (): int => (int) $this->getRecord()->getKey();

        return Action::make('estimatePdf')
            ->label('تنزيل التقدير PDF')
            ->icon('heroicon-o-document-arrow-down')
            ->color('gray')
            ->visible(static fn (): bool => app(LeadEstimates::class)->forLead($lead()) !== null)
            ->action(static function () use ($lead): StreamedResponse {
                $estimates = app(LeadEstimates::class);

                return response()->streamDownload(
                    static function () use ($estimates, $lead): void {
                        echo $estimates->pdf($lead());
                    },
                    $estimates->forLead($lead())->fileName ?? 'estimate.pdf',
                    ['Content-Type' => 'application/pdf'],
                );
            });
    }

    private function cancelVisitAction(): Action
    {
        return Action::make('cancelVisit')
            ->label('إلغاء المعاينة')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('الموعد هيرجع متاح لطلب تاني، والطلب هيرجع لحالة «مؤهل». العميل مش بيتبلّغ تلقائيًا — كلّمه.')
            ->visible(fn (): bool => $this->currentSlot() !== null
                && Auth::user()?->can('release', EngineerSlot::class) === true)
            ->action(function (): void {
                $slot = $this->currentSlot();

                if ($slot === null) {
                    return;
                }

                app(ReleaseSiteVisit::class)->handle($slot);

                Notification::make()->success()->title('اتلغت المعاينة')->send();

                $this->refreshFormData(['status']);
            });
    }

    private function currentSlot(): ?EngineerSlot
    {
        return EngineerSlot::query()
            ->where('lead_id', $this->getRecord()->getKey())
            ->where('starts_at', '>=', now('Africa/Cairo')->startOfDay()->utc())
            ->orderBy('starts_at')
            ->first();
    }

    /**
     * @return array<int, string>
     */
    private function slotOptions(): array
    {
        /** @var Lead $lead */
        $lead = $this->getRecord();

        $query = EngineerSlot::query()->bookable()->with('engineer');

        if ($lead->area_id !== null) {
            $query->forArea($lead->area_id);
        }

        return $query
            ->orderBy('starts_at')
            ->limit(100)
            ->get()
            ->mapWithKeys(static fn (EngineerSlot $slot): array => [
                $slot->getKey() => $slot->starts_at->timezone('Africa/Cairo')->translatedFormat('l j F — g:i a')
                    .' · '.($slot->engineer->name ?? '—'),
            ])
            ->all();
    }
}
