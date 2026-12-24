<?php

declare(strict_types=1);

namespace Finishing\Core\Contracts;

/**
 * Renders a Blade view to a PDF.
 *
 * ADR 22/24: the shared host disables proc_open, so Browsershot and any other
 * driver that shells out to Chromium cannot run. The mPDF driver, `MpdfRenderer`,
 * implements this interface. Application code must depend on this contract so
 * a move to a VPS only swaps the binding.
 */
interface PdfRenderer
{
    /**
     * Render a Blade view and return the PDF bytes.
     *
     * Implementations must handle Arabic shaping and RTL.
     *
     * @param  string  $view  Blade view name.
     * @param  array<string, mixed>  $data  View data.
     * @param  array<string, mixed>  $options  Driver hints: paper, orientation, margins.
     */
    public function render(string $view, array $data = [], array $options = []): string;

    /**
     * Render and write to disk, returning the absolute path written.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $options
     */
    public function save(string $view, string $path, array $data = [], array $options = []): string;
}
