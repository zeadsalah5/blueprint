<?php

declare(strict_types=1);

namespace Finishing\Core\Support;

use Finishing\Core\Contracts\PdfRenderer;
use Illuminate\Support\Facades\File;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * PDFs through mPDF: pure PHP, so it runs where `proc_open` is disabled
 * (ADR 22).
 *
 * The site's own font, as full TTF files. mPDF cannot read WOFF2, and Arabic
 * letters only join when the font's OpenType tables are there to say how, so
 * the subsets the website serves would not do either.
 */
final class MpdfRenderer implements PdfRenderer
{
    private const string FONT = 'plexarabic';

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $options
     */
    public function render(string $view, array $data = [], array $options = []): string
    {
        /** @var view-string $view */
        $html = view($view, $data)->render();
        $rtl = app()->getLocale() === Locales::DEFAULT;

        $temp = storage_path('framework/cache/mpdf');
        File::ensureDirectoryExists($temp);

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => $options['paper'] ?? 'A4',
            'orientation' => ($options['orientation'] ?? 'portrait') === 'landscape' ? 'L' : 'P',
            'margin_left' => 16,
            'margin_right' => 16,
            'margin_top' => 16,
            'margin_bottom' => 20,
            'tempDir' => $temp,
            'fontDir' => array_merge((new ConfigVariables)->getDefaults()['fontDir'], [resource_path('fonts/pdf')]),
            'fontdata' => (new FontVariables)->getDefaults()['fontdata'] + [
                self::FONT => [
                    'R' => 'IBMPlexSansArabic-Regular.ttf',
                    'B' => 'IBMPlexSansArabic-Bold.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 0,
                ],
            ],
            'default_font' => self::FONT,
        ]);

        $mpdf->SetDirectionality($rtl ? 'rtl' : 'ltr');
        $mpdf->WriteHTML($html);

        return (string) $mpdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $options
     */
    public function save(string $view, string $path, array $data = [], array $options = []): string
    {
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $this->render($view, $data, $options));

        return $path;
    }
}
