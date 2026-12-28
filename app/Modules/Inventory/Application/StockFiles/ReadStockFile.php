<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Support\Files\Csv;

/** Turns the CSV into lines. A file we can't use at all is refused here, before the check in the background. */
final class ReadStockFile
{
    /** @return array{columns: list<string>, lines: array<int, array<string, string>>} lines: number in the sheet => cells by column */
    public function __invoke(string $contents, string $locationName): array
    {
        if (! mb_check_encoding($contents, 'UTF-8') || str_contains($contents, "\0")) {
            throw StockFileException::badFile('This file can\'t be read. In Excel pick "Save as" and then "CSV UTF-8 (Comma delimited)".');
        }
        $header = null;
        $lines = [];
        $max = (int) config('inventory.vendor_stock.files.max_rows');
        foreach (Csv::read($contents) as $line => $cells) {
            if ($header === null) {
                $header = $this->header($cells);

                continue;
            }
            $row = [];
            foreach ($header as $place => $column) {
                if (in_array($column, StockFileColumns::READ, true)) {
                    $row[$column] = mb_substr($cells[$place] ?? '', 0, 300);
                }
            }
            if (implode('', $row) === '') {
                continue;
            }
            $this->mustBeFor($row['location'] ?? '', $locationName);
            $lines[$line] = $row;
            if (count($lines) > $max) {
                throw StockFileException::badFile('This file has more than '.number_format($max).' rows. Split it into smaller files.');
            }
        }
        if ($lines === []) {
            throw StockFileException::badFile('This file has no products. Start from our download.');
        }

        return ['columns' => array_values(array_intersect($header, StockFileColumns::READ)), 'lines' => $lines];
    }

    /**
     * @param  list<string>  $cells
     * @return array<int, string> place => column
     */
    private function header(array $cells): array
    {
        $header = array_map(fn (string $cell): string => (string) preg_replace('/[\s-]+/', '_', mb_strtolower($cell)), $cells);
        // Who starts without our download may only have barcodes.
        if (! in_array('sku', $header, true)) {
            $header = array_map(fn (string $column): string => $column === 'barcode' ? 'sku' : $column, $header);
        }
        $missing = array_diff(StockFileColumns::REQUIRED, $header);
        if ($missing !== []) {
            throw StockFileException::badFile('The first row must have the column names. Missing: '.implode(', ', $missing).'. Start from our download.');
        }
        foreach (StockFileColumns::READ as $column) {
            if (count(array_keys($header, $column, true)) > 1) {
                throw StockFileException::badFile("The column {$column} is in the file twice.");
            }
        }

        return $header;
    }

    private function mustBeFor(string $location, string $chosen): void
    {
        if ($location !== '' && mb_strtolower($location) !== mb_strtolower(trim($chosen))) {
            throw StockFileException::badFile('This file is for '.mb_substr($location, 0, 80).". You chose {$chosen}.");
        }
    }
}
