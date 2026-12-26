<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Carbon\CarbonImmutable;
use Finishing\Core\Actions\Action;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Projects\Enums\PaymentNews;
use Finishing\Projects\Events\PaymentChanged;
use Finishing\Projects\Models\PaymentMilestone;
use Finishing\Projects\Models\PaymentRequest;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Settings\PaymentSettings;
use Finishing\Projects\Support\ProjectLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

/**
 * Asks the customer for one payment. Pressed twice, it asks once.
 *
 * Who is asking and who is asked are written down as they are today: a paper
 * that was sent must not change when somebody edits the company's address.
 */
final class IssuePaymentRequest implements Action
{
    public function __construct(
        private readonly PaymentSettings $settings,
        private readonly CompanySettings $company,
    ) {}

    public function handle(PaymentMilestone $milestone, ?int $userId): PaymentRequest
    {
        return DB::transaction(function () use ($milestone, $userId): PaymentRequest {
            $locked = PaymentMilestone::query()->whereKey($milestone->getKey())->lockForUpdate()->firstOrFail();
            $standing = PaymentRequest::query()->where('standing_for', $locked->id)->first();

            if ($standing !== null) {
                return $standing;
            }

            $project = $locked->project;
            $today = CarbonImmutable::now('Africa/Cairo')->startOfDay();
            $tax = self::taxInside($locked->amount, $locked->tax_rate ?? 0);

            $request = PaymentRequest::query()->create([
                'reference' => Str::random(20),
                'project_id' => $project->id,
                'payment_milestone_id' => $locked->id,
                'standing_for' => $locked->id,
                'issued_on' => $today->toDateString(),
                'due_on' => $today->addDays($this->settings->due_days)->toDateString(),
                'subtotal' => $locked->amount - $tax,
                'tax_rate' => $locked->tax_rate,
                'tax' => $tax,
                'total' => $locked->amount,
                'seller' => $this->seller(),
                'buyer' => self::buyer($project),
                'issued_by' => $userId,
            ]);
            $request->update(['reference' => sprintf('PR-%s-%05d', $today->format('y'), $request->id)]);
            $request->lines()->create([
                'description' => $locked->name,
                'unit_price' => $locked->amount - $tax,
                'subtotal' => $locked->amount - $tax,
                'tax' => $tax,
                'total' => $locked->amount,
            ]);

            ProjectLog::record($project, 'payment.requested', 'إصدار مطالبة بدفعة', ['reference' => $request->reference, 'amount' => $request->total]);
            Event::dispatch(new PaymentChanged(PaymentNews::Requested, $request->id, $request->reference, $request->id));

            return $request;
        });
    }

    /** The contract's amounts include the tax. In whole piasters, rounded to the nearest. */
    private static function taxInside(int $amount, int $rate): int
    {
        return intdiv(2 * $amount * $rate + 10_000 + $rate, 2 * (10_000 + $rate));
    }

    /**
     * @return array<string, string>
     */
    private function seller(): array
    {
        $address = $this->company->showsAddress()
            ? [$this->company->address_line, $this->company->address_district, $this->company->address_city, $this->company->address_governorate]
            : [];

        return array_filter([
            'name' => trim((string) ($this->company->legal_name['ar'] ?? '')) ?: trim((string) ($this->company->name['ar'] ?? '')),
            'phone' => (string) $this->company->primaryPhone(),
            'address' => implode('، ', array_filter($address)),
            'tax_number' => (string) $this->settings->tax_number,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private static function buyer(Project $project): array
    {
        return array_filter([
            'name' => $project->customer->name,
            'phone' => $project->customer->phone,
            'email' => (string) $project->customer->email,
        ]);
    }
}
