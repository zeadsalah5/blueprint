<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Crm\Contracts\LeadDeals;
use Finishing\Identity\Actions\FindOrCreateCustomer;
use Finishing\Sales\Data\SignatureInput;
use Finishing\Sales\Enums\ContractProblem;
use Finishing\Sales\Enums\ContractStatus;
use Finishing\Sales\Events\ContractSigned;
use Finishing\Sales\Exceptions\ContractRefused;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Models\SignatureCode;
use Finishing\Sales\Support\CodeCheck;
use Finishing\Sales\Support\ContractFiles;
use Finishing\Sales\Support\ContractFingerprint;
use Finishing\Sales\Support\SignatureImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Throwable;

/**
 * The customer signs, and the deal is won.
 *
 * The signature, the won lead, the customer and the project are one
 * transaction: a signed contract with no project behind it is a job nobody
 * knows they have. `ContractSigned` is therefore dispatched inside it, and a
 * listener that throws takes the signature back with it. Whatever leaves the
 * building waits for the commit.
 */
final class SignContract implements Action
{
    public function __construct(
        private readonly CodeCheck $codes,
        private readonly LeadDeals $leads,
        private readonly FindOrCreateCustomer $customers,
    ) {}

    public function handle(Contract $contract, SignatureInput $input): Contract
    {
        $name = trim($input->name);

        if ($name === '') {
            throw new ContractRefused(ContractProblem::NameMissing);
        }

        $image = SignatureImage::clean($input->drawing);
        self::assertOpen($contract->refresh());

        // Outside the transaction: a wrong guess has to stay counted.
        $code = $this->codes->pass($contract, $input->code);

        $path = ContractFiles::store($contract, 'signature-'.Str::lower(Str::random(12)).'.png', $image);

        try {
            return DB::transaction(function () use ($contract, $input, $name, $code, $path): Contract {
                $locked = Contract::query()->whereKey($contract->getKey())->lockForUpdate()->firstOrFail();
                self::assertOpen($locked);

                if ($locked->fingerprint !== $input->fingerprint || ContractFingerprint::of($locked) !== $locked->fingerprint) {
                    throw new ContractRefused(ContractProblem::Changed);
                }

                if (SignatureCode::query()->whereKey($code->id)->whereNull('used_at')->update(['used_at' => now()]) !== 1) {
                    throw new ContractRefused(ContractProblem::CodeDead);
                }

                $signature = $locked->signature()->create([
                    'name' => $name,
                    'image_path' => $path,
                    'fingerprint' => $locked->fingerprint,
                    'email' => $locked->customer_email,
                    'ip' => $input->ip,
                    'user_agent' => $input->userAgent === null ? null : Str::limit($input->userAgent, 490),
                ]);

                $found = $this->customers->handle($locked->customer_name, $locked->customer_phone, $locked->customer_email);

                $locked->update([
                    'status' => ContractStatus::Signed,
                    'signed_at' => $signature->created_at,
                    'customer_id' => $found->customer->id,
                    'email_taken' => $found->emailTaken,
                ]);

                $leadId = $locked->quotation->lead_id;
                $this->leads->markWon($leadId);

                $event = new ContractSigned(
                    contractId: $locked->id,
                    reference: $locked->reference,
                    customerId: $found->customer->id,
                    areaId: $this->leads->find($leadId)?->areaId,
                    total: $locked->total,
                );

                activity()->performedOn($locked)->event($event->name())
                    ->withProperties($event->payload() + ['ip' => $input->ip])->log('توقيع عقد');

                Event::dispatch($event);

                return $locked;
            });
        } catch (Throwable $failure) {
            ContractFiles::delete($path);

            throw $failure;
        }
    }

    private static function assertOpen(Contract $contract): void
    {
        if ($contract->status !== ContractStatus::AwaitingSignature) {
            throw new ContractRefused(ContractProblem::NotOpen);
        }

        if ($contract->isExpired()) {
            throw new ContractRefused(ContractProblem::Expired);
        }
    }
}
