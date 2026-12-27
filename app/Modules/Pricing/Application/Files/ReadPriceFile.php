<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Support\Files\Csv;

/** Turns the CSV into lines. A file we can't use at all is refused here, before the check in the background. */
final class ReadPriceFile
{
    /** @return array{columns: list<string>, lines: array<int, array<string, string>>} lines: number in the sheet => cells by column */
    public function __invoke(string $contents): array
    {
        if (! mb_check_encoding($contents, 'UTF-8') || str_contains($contents, "\0")) {
            throw PriceFileException::badFile('This file can\'t be read. In Excel pick "Save as" and then "CSV UTF-8 (Comma delimited)".');
        }
        $header = null;
        $lines = [];
        $max = (int) config('pricing.files.max_rows');
        foreach (Csv::read($contents) as $line => $cells) {
            if ($header === null) {
                $header = $this->header($cells);

                continue;
            }
            $row = [];
            foreach ($header as $place => $column) {
                if (in_array($column, PriceFileColumns::READ, true)) {
                    $row[$column] = mb_substr($cells[$place] ?? '', 0, 300);
                }
            }
            if (implode('', $row) === '') {
                continue;
            }
            $lines[$line] = $row;
            if (count($lines) > $max) {
                throw PriceFileException::badFile('This file has more than '.number_format($max).' lines. Split it into smaller files.');
            }
        }
        if ($lines === []) {
            throw PriceFileException::badFile('This file has no prices. Start from our download.');
        }

        return ['columns' => array_values(array_intersect($header, PriceFileColumns::READ)), 'lines' => $lines];
    }

    /**
     * @param  list<string>  $cells
     * @return array<int, string> place => column
     */
    private function header(array $cells): array
    {
        $header = array_map(fn (string $cell): string => (string) preg_replace('/[\s-]+/', '_', mb_strtolower($cell)), $cells);
        $missing = array_diff(PriceFileColumns::REQUIRED, $header);
        if ($missing !== []) {
            throw PriceFileException::badFile('The first line must have the column names. Missing: '.implode(', ', $missing).'. Start from our download.');
        }
        foreach (PriceFileColumns::READ as $column) {
            if (count(array_keys($header, $column, true)) > 1) {
                throw PriceFileException::badFile("The column {$column} is in the file twice.");
            }
        }

        return $header;
    }
}
