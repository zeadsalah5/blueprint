<?php

declare(strict_types=1);

namespace Finishing\Projects\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Identity\Models\Customer;
use Finishing\Projects\Enums\PaymentNews;
use Finishing\Projects\Enums\ProjectProblem;
use Finishing\Projects\Enums\ProofStatus;
use Finishing\Projects\Events\PaymentChanged;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Models\PaymentProof;
use Finishing\Projects\Models\PaymentRequest;
use Finishing\Projects\Support\ProjectLog;
use Finishing\Projects\Support\ProofFiles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Throwable;

/** Keeps a customer's picture of a transfer for finance to look at. It changes no balance. */
final class SubmitPaymentProof implements Action
{
    /** More than one, because a payment may be sent in two transfers. */
    private const int MOST_WAITING = 3;

    public function __construct(private readonly ProofFiles $files) {}

    public function handle(PaymentRequest $request, Customer $customer, string $path, ?string $note = null): PaymentProof
    {
        $project = $request->project;

        if ($project->customer_id !== $customer->id) {
            throw new ProjectRefused(ProjectProblem::NotYours);
        }

        $ulid = (string) Str::ulid();
        $this->files->store($project->ulid, $ulid, $path);

        try {
            return DB::transaction(static function () use ($request, $customer, $ulid, $note): PaymentProof {
                $locked = PaymentRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();

                if ($locked->outstanding() === 0) {
                    throw new ProjectRefused(ProjectProblem::RequestClosed);
                }

                if ($locked->proofs()->where('status', ProofStatus::Waiting)->count() >= self::MOST_WAITING) {
                    throw new ProjectRefused(ProjectProblem::TooManyProofs);
                }

                $proof = PaymentProof::query()->create([
                    'ulid' => $ulid,
                    'project_id' => $locked->project_id,
                    'payment_request_id' => $locked->id,
                    'customer_id' => $customer->id,
                    'status' => ProofStatus::Waiting,
                    'note' => blank($note) ? null : Str::limit(trim($note), 490),
                ]);

                ProjectLog::record($locked->project, 'payment.proof_sent', 'صورة تحويل من العميل', ['request' => $locked->reference], $customer);
                Event::dispatch(new PaymentChanged(PaymentNews::ProofSent, $locked->id, $locked->reference, $proof->id));

                return $proof;
            });
        } catch (Throwable $failure) {
            $this->files->delete($project->ulid, $ulid);

            throw $failure;
        }
    }
}
