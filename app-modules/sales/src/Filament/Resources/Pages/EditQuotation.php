<?php

declare(strict_types=1);

namespace Finishing\Sales\Filament\Resources\Pages;

use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;
use Finishing\Sales\Actions\RenderQuotationPdf;
use Finishing\Sales\Actions\ReviseQuotation;
use Finishing\Sales\Actions\SaveQuotationDraft;
use Finishing\Sales\Actions\SendQuotation;
use Finishing\Sales\Data\QuotedUnit;
use Finishing\Sales\Exceptions\QuotationRefused;
use Finishing\Sales\Filament\Resources\QuotationResource;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Models\QuotationVersion;
use Finishing\Sales\Support\DraftForm;
use Finishing\Sales\Support\QuotationLink;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Writes the open draft. With no draft open, it shows what was sent and nothing can be typed. */
class EditQuotation extends EditRecord
{
    protected static string $resource = QuotationResource::class;

    public function getTitle(): string
    {
        $version = $this->quotation()->latestVersion;

        return 'عرض سعر '.$this->quotation()->reference.' — نسخة '.($version->number ?? 1);
    }

    public function form(Schema $schema): Schema
    {
        return parent::form($schema)->disabled(fn (): bool => ! $this->hasDraft());
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $version = $this->quotation()->latestVersion;

        return [
            'customer_email' => $data['customer_email'] ?? null,
            'note' => $version?->note,
            'size_sqm' => $version?->size_sqm,
            'finishing_level_id' => $version?->finishing_level_id,
            'is_whole_unit' => $version->is_whole_unit ?? false,
            'sections' => $version === null ? [] : DraftForm::fromVersion($version),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $quotation = $this->quotation();

        try {
            app(SaveQuotationDraft::class)->handle(
                $quotation,
                DraftForm::toDraft((array) ($data['sections'] ?? []), $quotation->locale),
                $data['customer_email'] ?? null,
                $data['note'] ?? null,
                new QuotedUnit(
                    blank($data['size_sqm'] ?? null) ? null : (int) $data['size_sqm'],
                    blank($data['finishing_level_id'] ?? null) ? null : (int) $data['finishing_level_id'],
                    (bool) ($data['is_whole_unit'] ?? false),
                ),
            );
        } catch (QuotationRefused $refused) {
            $this->refused($refused);
            $this->halt();
        }

        return $quotation->refresh();
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'اتحفظت المسودة';
    }

    /**
     * @return array<Action|ActionGroup>
     */
    protected function getFormActions(): array
    {
        return $this->hasDraft() ? [$this->getSaveFormAction()->label('حفظ المسودة')] : [];
    }

    /**
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('send')
                ->label('حفظ وإرسال للعميل')
                ->icon('heroicon-o-paper-airplane')
                ->visible(fn (): bool => $this->hasDraft())
                ->requiresConfirmation()
                ->modalDescription('العميل هيوصله إيميل فيه رابط العرض. بعد الإرسال النسخة دي ما تتعدلش، وأي تغيير بيبقى نسخة جديدة.')
                ->action(function (): void {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                    $this->attempt(function (): void {
                        app(SendQuotation::class)->handle($this->quotation());
                        Notification::make()->success()->title('العرض اتبعت للعميل')->send();
                    });
                }),
            Action::make('revise')
                ->label('نسخة جديدة')
                ->icon('heroicon-o-document-duplicate')
                ->visible(fn (): bool => ! $this->hasDraft() && ! $this->quotation()->isSigned())
                ->requiresConfirmation()
                ->modalDescription('هتتفتح نسخة من العرض تقدر تعدّلها. العميل هيفضل شايف النسخة الحالية لحد ما تبعت الجديدة، ولو فيه عقد لسه ما اتوقّعش هيتلغي وقتها.')
                ->action(fn () => $this->attempt(fn () => app(ReviseQuotation::class)->handle($this->quotation()))),
            Action::make('whatsapp')
                ->label('ابعته على واتساب')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color('success')
                ->visible(fn (): bool => $this->quotation()->sentVersion() !== null)
                ->url(fn (): string => QuotationLink::whatsapp($this->quotation()), shouldOpenInNewTab: true),
            ActionGroup::make($this->versionActions())->label('النسخ PDF')->icon('heroicon-o-arrow-down-tray')->button()->color('gray'),
        ];
    }

    /**
     * Every version, sent or not, as the customer has it on paper.
     *
     * @return array<int, Action>
     */
    private function versionActions(): array
    {
        $actions = [];

        foreach ($this->quotation()->versions()->reorder('number', 'desc')->get() as $version) {
            $sent = $version->sent_at?->timezone('Africa/Cairo')->format('Y-m-d') ?? 'مسودة';

            $actions[] = Action::make('pdf'.$version->number)
                ->label("نسخة {$version->number} — {$sent}")
                ->action(static fn (): StreamedResponse => self::download($version));
        }

        return $actions;
    }

    private static function download(QuotationVersion $version): StreamedResponse
    {
        return response()->streamDownload(
            static function () use ($version): void {
                echo app(RenderQuotationPdf::class)->handle($version);
            },
            RenderQuotationPdf::fileName($version),
            ['Content-Type' => 'application/pdf'],
        );
    }

    private function attempt(Closure $work): void
    {
        try {
            $work();
        } catch (QuotationRefused $refused) {
            $this->refused($refused);

            return;
        }

        $this->redirect(QuotationResource::getUrl('edit', ['record' => $this->quotation()]));
    }

    private function refused(QuotationRefused $refused): void
    {
        Notification::make()->danger()->title($refused->problem->message('ar'))->persistent()->send();
    }

    private function hasDraft(): bool
    {
        return $this->quotation()->draft() !== null;
    }

    private function quotation(): Quotation
    {
        $record = $this->getRecord();
        assert($record instanceof Quotation);

        return $record;
    }
}
