<?php

declare(strict_types=1);

namespace Finishing\Pricing\Support;

use Finishing\Notifications\Contracts\MessagePaper;
use Finishing\Pricing\Actions\RenderEstimatePdf;
use Finishing\Pricing\Models\Estimate;
use Illuminate\Mail\Mailables\Attachment;

final class EstimatePaper implements MessagePaper
{
    public function __construct(private readonly RenderEstimatePdf $render) {}

    public function attachment(int $id): Attachment
    {
        $estimate = Estimate::query()->findOrFail($id);

        return Attachment::fromData(fn (): string => $this->render->handle($estimate), RenderEstimatePdf::fileName($estimate))->withMime('application/pdf');
    }
}
