<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Sales\Enums\ResponseKind;
use Finishing\Sales\Models\QuotationResponse;
use Finishing\Sales\Models\QuotationVersion;
use Finishing\Sales\Support\AnswerRecorder;

/** The customer says no, and why. Whether the lead is lost stays with sales. */
final class RejectQuotation implements Action
{
    public function __construct(private readonly AnswerRecorder $answers) {}

    /**
     * @param  array<string, string>  $choices
     */
    public function handle(QuotationVersion $version, string $reason, array $choices = [], ?string $ip = null): QuotationResponse
    {
        return $this->answers->record($version, ResponseKind::Rejected, $choices, $reason, $ip);
    }
}
