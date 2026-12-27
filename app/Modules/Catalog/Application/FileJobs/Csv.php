<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\FileJobs;

/** Reads and writes CSV the way Excel, LibreOffice and Google Sheets understand it. */
final class Csv
{
    private const BOM = "\xEF\xBB\xBF";

    /** A cell that starts like this is a formula in Excel, also when a vendor or customer wrote it. */
    private const FORMULA = ['=', '+', '-', '@', "\t", "\r"];

    /**
     * Comma or semicolon, whatever the first line uses more (Excel in India and Europe differ).
     *
     * @return \Generator<int, list<string>> line in the sheet (the header is 1) => cells, trimmed
     */
    public static function read(string $contents): \Generator
    {
        if (str_starts_with($contents, self::BOM)) {
            $contents = substr($contents, strlen(self::BOM));
        }
        $header = strtok($contents, "\r\n") ?: '';
        $separator = substr_count($header, ';') > substr_count($header, ',') ? ';' : ',';

        $file = self::memory();
        fwrite($file, $contents);
        rewind($file);
        $line = 0;
        while (($cells = fgetcsv($file, null, $separator, '"', '')) !== false) {
            // An empty line is [null]. A cell with a line break inside still counts as one line, like in the sheet.
            yield ++$line => array_map(fn (?string $cell): string => self::plain((string) $cell), $cells);
        }
        fclose($file);
    }

    /** @param  iterable<list<string|int|null>>  $rows */
    public static function write(iterable $rows): string
    {
        $file = self::memory();
        self::start($file);
        foreach ($rows as $row) {
            self::add($file, $row);
        }
        rewind($file);
        $contents = (string) stream_get_contents($file);
        fclose($file);

        return $contents;
    }

    /** @param  resource  $file */
    public static function start($file): void
    {
        // Without it Excel shows ₹ and Hindi letters wrong.
        fwrite($file, self::BOM);
    }

    /**
     * @param  resource  $file
     * @param  list<string|int|null>  $row
     */
    public static function add($file, array $row): void
    {
        fputcsv($file, array_map(fn (string|int|null $cell): string => self::safe((string) $cell), $row), ',', '"', '', "\r\n");
    }

    private static function safe(string $cell): string
    {
        return $cell !== '' && in_array($cell[0], self::FORMULA, true) ? "'{$cell}" : $cell;
    }

    /** Takes the quote of safe() away again. */
    private static function plain(string $cell): string
    {
        $cell = trim($cell);

        return strlen($cell) > 1 && $cell[0] === "'" && in_array($cell[1], self::FORMULA, true) ? substr($cell, 1) : $cell;
    }

    /** @return resource */
    private static function memory()
    {
        return fopen('php://temp', 'r+') ?: throw new \RuntimeException('No memory for a CSV file.');
    }
}
