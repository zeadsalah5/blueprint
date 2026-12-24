<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Sales\Enums\ResponseKind;
use Finishing\Sales\Models\QuotationResponse;
use Finishing\Sales\Models\QuotationVersion;
use Finishing\Sales\Support\AnswerRecorder;
use Illuminate\Support\Facades\DB;

/**
 * The customer agrees to the offer, and the contract is written in the same
 * step. The deal is won when that is signed, not here.
 */
final class AcceptQuotation implements Action
{
    public function __construct(
        private readonly AnswerRecorder $answers,
        private readonly IssueContract $issue,
    ) {}

    /**
     * @param  array<string, string>  $choices
     */
    public function handle(QuotationVersion $version, array $choices = [], ?string $ip = null): QuotationResponse
    {
        return DB::transaction(function () use ($version, $choices, $ip): QuotationResponse {
            $response = $this->answers->record($version, ResponseKind::Accepted, $choices, null, $ip);
            $this->issue->handle($version, $response);

            return $response;
        });
    }
}
