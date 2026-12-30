<?php

namespace App\Services\Exports;

use App\Enums\PaperSize;
use Dompdf\Dompdf;
use Dompdf\FontMetrics;
use Dompdf\Options;
use Illuminate\Support\Facades\File;

/**
 * Makes PDFs with PHP alone, because shared hosting cannot run a browser.
 * Dompdf lays out the text; this class then writes what depends on the finished
 * pages: page numbers, the running title and the numbers in the table of contents.
 */
class PdfService
{
    /** The fonts of the editor and the free ones that print them. */
    private const FONTS = [
        'Georgia' => ['resources/fonts', ['Gelasio-Regular', 'Gelasio-Bold', 'Gelasio-Italic', 'Gelasio-BoldItalic']],
        'Arial' => ['resources/fonts', ['LiberationSans-Regular', 'LiberationSans-Bold', 'LiberationSans-Italic', 'LiberationSans-BoldItalic']],
        'Times New Roman' => ['resources/fonts', ['LiberationSerif-Regular', 'LiberationSerif-Bold', 'LiberationSerif-Italic', 'LiberationSerif-BoldItalic']],
        'Verdana' => ['vendor/dompdf/dompdf/lib/fonts', ['DejaVuSans', 'DejaVuSans-Bold', 'DejaVuSans-Oblique', 'DejaVuSans-BoldOblique']],
    ];

    private const VARIANTS = [['normal', 'normal'], ['bold', 'normal'], ['normal', 'italic'], ['bold', 'italic']];

    /**
     * @param  string  $html  Trusted, already sanitized HTML
     * @param  array  $style  Configuration of a visual template
     */
    public function render(string $html, PaperSize $paper, array $style, string $title, string $author, bool $hasCover): string
    {
        $dompdf = $this->dompdf($paper);
        $entries = [];
        $pages = [];

        $dompdf->setCallbacks([[
            'event' => 'end_frame',
            'f' => function ($frame, $canvas) use (&$entries, &$pages) {
                $node = $frame->get_node();

                if (! $node instanceof \DOMElement || ! preg_match('/^(contents|section)-(\d+)$/', $node->getAttribute('id'), $match)) {
                    return;
                }

                if ($match[1] === 'section') {
                    $pages[$match[2]] ??= $canvas->get_page_number();
                } else {
                    [$x, $y, $width] = $frame->get_padding_box();
                    $entries[$match[2]] = ['page' => $canvas->get_page_number(), 'right' => $x + $width, 'top' => $y];
                }
            },
        ]]);

        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();
        $dompdf->addInfo('Title', $title);
        $dompdf->addInfo('Author', $author);

        $dompdf->getCanvas()->page_script(function (int $page, int $count, $canvas, FontMetrics $metrics) use ($style, $title, $hasCover, $entries, $pages) {
            $font = $metrics->getFont($style['body_font']);
            $color = $this->rgb($style['text_color']);

            foreach ($entries as $key => $entry) {
                if ($entry['page'] === $page && isset($pages[$key])) {
                    $number = (string) $pages[$key];
                    $canvas->text($entry['right'] - $metrics->getTextWidth($number, $font, $style['size']), $entry['top'], $number, $font, $style['size'], $color);
                }
            }

            if (! $hasCover || $page > 1) {
                $this->furniture($canvas, $metrics, $font, $style, $title, $page);
            }
        });

        return $dompdf->output();
    }

    /** The running title and the page number, inside the margins. */
    private function furniture($canvas, FontMetrics $metrics, string $font, array $style, string $title, int $page): void
    {
        $size = 9.5;
        $color = $this->rgb($style['text_color']);
        $margin = $style['margin'] * 72 / 25.4;
        $right = $canvas->get_width() - $margin;
        $width = fn (string $text) => $metrics->getTextWidth($text, $font, $size);
        $top = $margin * 0.55;

        [$x, $y] = match ($style['page_number']) {
            'top-right' => [$right - $width((string) $page), $top],
            'bottom-right' => [$right - $width((string) $page), $canvas->get_height() - $margin * 0.65],
            default => [($canvas->get_width() - $width((string) $page)) / 2, $canvas->get_height() - $margin * 0.65],
        };
        $canvas->text($x, $y, (string) $page, $font, $size, $color);

        // The first page already carries the title.
        if ($style['header'] && $page > 1) {
            $room = $right - $margin - 40;
            $short = $title;

            while ($width($short) > $room) {
                $short = rtrim(mb_substr($short, 0, mb_strlen(rtrim($short, '…')) - 1)).'…';
            }

            $canvas->text($margin, $top, $short, $font, $size, $color);
        }
    }

    private function dompdf(PaperSize $paper): Dompdf
    {
        $cache = storage_path('framework/pdf-fonts');
        File::ensureDirectoryExists($cache);

        $dompdf = new Dompdf(new Options([
            'fontDir' => $cache,
            'fontCache' => $cache,
            'tempDir' => $cache,
            'chroot' => [resource_path('fonts'), base_path('vendor/dompdf/dompdf/lib/fonts')],
            // Images arrive inside the HTML, so nothing is ever fetched.
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'isFontSubsettingEnabled' => true,
            'defaultFont' => 'DejaVu Serif',
            'fontHeightRatio' => 1.0,
            'dpi' => 96,
        ]));
        $dompdf->setPaper($paper->value);

        foreach (self::FONTS as $family => [$folder, $files]) {
            foreach (self::VARIANTS as $index => [$weight, $slope]) {
                $dompdf->getFontMetrics()->registerFont(['family' => $family, 'weight' => $weight, 'style' => $slope], base_path("$folder/{$files[$index]}.ttf"));
            }
        }

        return $dompdf;
    }

    /** @return array{0: float, 1: float, 2: float} */
    private function rgb(string $hex): array
    {
        return array_map(fn (string $pair) => hexdec($pair) / 255, str_split(ltrim($hex, '#'), 2));
    }
}
