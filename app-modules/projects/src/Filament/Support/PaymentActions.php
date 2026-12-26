<?php

declare(strict_types=1);

namespace Finishing\Projects\Filament\Support;

use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Finishing\Core\ValueObjects\Money;
use Finishing\Identity\Models\User;
use Finishing\Projects\Actions\CancelPaymentRequest;
use Finishing\Projects\Actions\IssuePaymentRequest;
use Finishing\Projects\Actions\RecordPayment;
use Finishing\Projects\Actions\RenderPaymentRequestPdf;
use Finishing\Projects\Data\PaymentEntry;
use Finishing\Projects\Enums\MilestoneState;
use Finishing\Projects\Enums\PaymentMethod;
use Finishing\Projects\Models\PaymentMilestone;
use Finishing\Projects\Models\PaymentRequest;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Support\CustomerPayments;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** What finance does with one payment, the same on a project's tab and on the dues page. */
final class PaymentActions
{
    public static function mayCollect(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('collect', Project::class);
    }

    public static function issue(): Action
    {
        return Action::make('issue')->label('إصدار مطالبة')->icon('heroicon-o-paper-airplane')
            ->visible(static fn (PaymentMilestone $record): bool => $record->request === null && self::mayCollect())
            ->color(static fn (PaymentMilestone $record): string => $record->isReady() ? 'primary' : 'gray')
            ->requiresConfirmation()
            ->modalHeading(static fn (PaymentMilestone $record): string => 'مطالبة بمبلغ '.Money::fromPiasters($record->amount)->format())
            ->modalDescription(static fn (PaymentMilestone $record): string => ($record->isReady() ? '' : 'خد بالك: معاد الدفعة دي لسه ماجاش. ')
                .(CustomerPayments::areOpen() ? 'هتظهر للعميل في البوابة وهيوصله إيميل.' : 'الدفعات مقفولة عن العملاء، فمش هيوصله حاجة. نزّل الـ PDF وابعته بنفسك.'))
            ->action(static function (PaymentMilestone $record): void {
                Refusal::guard(static fn () => app(IssuePaymentRequest::class)->handle($record, (int) Auth::id()), 'المطالبة صدرت');
            });
    }

    public static function record(): Action
    {
        return Action::make('record')->label('تسجيل دفعة')->icon('heroicon-o-banknotes')->color('success')
            ->visible(static fn (PaymentMilestone $record): bool => in_array($record->state(), [MilestoneState::Requested, MilestoneState::Overdue], true) && self::mayCollect())
            ->modalDescription('بعد التسجيل مش هتتعدل. لو فيه غلطة، تتلغي بسبب وتتسجل من جديد.')
            ->fillForm(static fn (PaymentMilestone $record): array => ['key' => (string) Str::uuid()] + self::defaults($record->request))
            ->schema([Hidden::make('key')->required(), ...self::entry()])
            ->action(static function (PaymentMilestone $record, array $data): void {
                $request = $record->request;

                if ($request !== null) {
                    Refusal::guard(static fn () => app(RecordPayment::class)->handle($request, self::read($data), (string) $data['key'], (int) Auth::id()), 'الدفعة اتسجلت');
                }
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')->label('إلغاء المطالبة')->icon('heroicon-o-x-mark')->color('danger')
            ->visible(static fn (PaymentMilestone $record): bool => $record->request !== null && $record->request->paid() === 0 && self::mayCollect())
            ->schema([self::reason('سبب الإلغاء')])
            ->action(static function (PaymentMilestone $record, array $data): void {
                $request = $record->request;

                if ($request !== null) {
                    Refusal::guard(static fn () => app(CancelPaymentRequest::class)->handle($request, (string) $data['reason'], (int) Auth::id()), 'المطالبة اتلغت');
                }
            });
    }

    public static function pdf(): Action
    {
        return Action::make('pdf')->label('PDF')->icon('heroicon-o-arrow-down-tray')->color('gray')
            ->visible(static fn (PaymentMilestone $record): bool => $record->request !== null)
            ->action(static function (PaymentMilestone $record): ?StreamedResponse {
                $request = $record->request;

                return $request === null ? null : self::download(app(RenderPaymentRequestPdf::class)->handle($request), RenderPaymentRequestPdf::fileName($request));
            });
    }

    public static function download(string $pdf, string $name): StreamedResponse
    {
        return response()->streamDownload(static function () use ($pdf): void {
            echo $pdf;
        }, $name, ['Content-Type' => 'application/pdf']);
    }

    public static function reason(string $label): Textarea
    {
        return Textarea::make('reason')->label($label)->required()->maxLength(490)->rows(3);
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(?PaymentRequest $request): array
    {
        return [
            'amount' => Money::fromPiasters($request?->outstanding() ?? 0)->toDecimalString(),
            'method' => PaymentMethod::Transfer->value,
            'paid_on' => now('Africa/Cairo')->toDateString(),
        ];
    }

    /**
     * @return array<int, TextInput|Select|DatePicker>
     */
    public static function entry(): array
    {
        return [
            TextInput::make('amount')->label('المبلغ اللي وصل')->suffix('جنيه')
                ->regex('/^(?!0+(\.0{1,2})?$)\d{1,9}(\.\d{1,2})?$/')->required(),
            Select::make('method')->label('الطريقة')->options(PaymentMethod::options())->required(),
            DatePicker::make('paid_on')->label('تاريخ الدفع')->required()->maxDate(static fn () => now('Africa/Cairo')->toDateString()),
            TextInput::make('bank_reference')->label('رقم العملية أو الشيك')->maxLength(100),
            TextInput::make('note')->label('ملاحظة داخلية')->maxLength(490),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function read(array $data): PaymentEntry
    {
        $method = $data['method'];

        return new PaymentEntry(
            amount: Money::fromString((string) $data['amount'])->piasters,
            method: $method instanceof PaymentMethod ? $method : PaymentMethod::from((string) $method),
            paidOn: CarbonImmutable::parse((string) $data['paid_on']),
            bankReference: blank($data['bank_reference'] ?? null) ? null : (string) $data['bank_reference'],
            note: blank($data['note'] ?? null) ? null : (string) $data['note'],
        );
    }
}
