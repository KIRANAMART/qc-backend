<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Pdf;

/**
 * Writes text and lines on A4 pages with the fonts every PDF reader has, so a plain order needs no package. Only Latin
 * letters: other scripts become "?". Sizes and places are in points from the top left corner; the page is 595 x 842.
 */
final class PdfPage
{
    private const HEIGHT = 842;

    /** Helvetica, thousandths of the size, from the space to "~". */
    private const WIDTHS = [278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015,
        667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333,
        556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584];

    /** @var non-empty-list<string> */
    private array $pages = [''];

    public function newPage(): void
    {
        $this->pages[] = '';
    }

    public function text(float $x, float $y, string $text, float $size = 9, bool $bold = false): void
    {
        $this->add(sprintf('BT /F%d %.1F Tf %.2F %.2F Td (%s) Tj ET', $bold ? 2 : 1, $size, $x, self::HEIGHT - $y, addcslashes(self::latin($text), '\\()')));
    }

    /** Ends at $x. */
    public function right(float $x, float $y, string $text, float $size = 9, bool $bold = false): void
    {
        $this->text($x - self::width($text, $size, $bold), $y, $text, $size, $bold);
    }

    public function line(float $x1, float $y, float $x2): void
    {
        $this->add(sprintf('0.5 w 0.6 G %.2F %.2F m %.2F %.2F l S', $x1, self::HEIGHT - $y, $x2, self::HEIGHT - $y));
    }

    /** @return non-empty-list<string> the text in lines that are not wider than $width */
    public static function wrap(string $text, float $width, float $size = 9): array
    {
        $lines = [''];
        foreach (preg_split('/\s+/u', trim($text)) ?: [] as $word) {
            $last = array_key_last($lines);
            $longer = trim("{$lines[$last]} {$word}");
            if ($lines[$last] === '' || self::width($longer, $size) <= $width) {
                $lines[$last] = $longer;
            } else {
                $lines[] = $word;
            }
        }

        return $lines;
    }

    public function output(string $title): string
    {
        $count = count($this->pages);
        $kids = implode(' ', array_map(fn (int $i): string => (5 + 2 * $i).' 0 R', array_keys($this->pages)));
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            "<< /Type /Pages /Kids [{$kids}] /Count {$count} >>",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        foreach ($this->pages as $i => $content) {
            $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.(6 + 2 * $i).' 0 R >>';
            $objects[] = '<< /Length '.strlen($content).">>\nstream\n{$content}\nendstream";
        }
        $objects[] = '<< /Title ('.addcslashes(self::latin($title), '\\()').') >>';
        $pdf = "%PDF-1.4\n";
        $places = [];
        foreach ($objects as $i => $object) {
            $places[] = sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $size = count($objects) + 1;
        $start = strlen($pdf);

        return $pdf."xref\n0 {$size}\n0000000000 65535 f \n".implode('', $places)."trailer\n<< /Size {$size} /Root 1 0 R /Info ".count($objects)." 0 R >>\nstartxref\n{$start}\n%%EOF\n";
    }

    private static function width(string $text, float $size, bool $bold = false): float
    {
        $sum = 0;
        foreach (str_split(self::latin($text)) as $character) {
            $sum += self::WIDTHS[ord($character) - 32] ?? 556;
        }

        // Bold digits are as wide as the others, bold letters a little wider.
        return $sum * $size / 1000 * ($bold && preg_match('/[a-z]/i', $text) === 1 ? 1.07 : 1);
    }

    private static function latin(string $text): string
    {
        $text = str_replace(['₹', "\u{2013}", "\u{2014}"], ['Rs ', '-', '-'], $text);

        return mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
    }

    private function add(string $command): void
    {
        $this->pages[array_key_last($this->pages)] .= $command."\n";
    }
}
