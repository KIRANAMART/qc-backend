<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Application\Brands\FindBrandsByName;
use App\Modules\Catalog\Application\FileJobs\Csv;
use App\Modules\Catalog\Application\FileJobs\FileJobException;
use App\Modules\Catalog\Application\FileJobs\ProductColumns;
use App\Modules\Catalog\Application\Products\LoadProductContext;
use App\Modules\Catalog\Application\Products\PackSizeRules;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Domain\Models\ImportProblem;
use App\Modules\Catalog\Domain\Models\ImportProduct;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;

/**
 * Reads the CSV, puts the lines of each product together and saves them, all or nothing. Problems that need the whole
 * file, like a barcode that is in it twice, are found here; the rest by the check job.
 */
final class ReadImportFile
{
    private const CHUNK = 500;

    public function __construct(private readonly LoadProductContext $context) {}

    /** Inside a transaction. @return FileJob with its columns and number of rows filled in, not saved */
    public function __invoke(FileJob $job, string $contents): FileJob
    {
        [$columns, $ignored, $rows] = $this->rows($contents);
        $groups = $this->group($rows, $job->mayChange());

        ImportProduct::query()->where('file_job_id', $job->id)->delete();
        $products = [];
        $problems = [];
        foreach ($groups as $position => $group) {
            $id = (new ImportProduct)->newUniqueId();
            $products[] = [
                'id' => $id, 'file_job_id' => $job->id, 'position' => $position + 1, 'rows' => json_encode($group->rows, JSON_THROW_ON_ERROR), 'row_count' => count($group->rows),
                'first_line' => $group->rows[0]['line'], 'name' => mb_substr($group->name, 0, 200), 'product_id' => $group->productId,
            ];
            foreach ($group->problems as $problem) {
                $problems[] = ImportProblems::row($job->id, $id, 'file', $problem);
            }
        }
        foreach (array_chunk($products, self::CHUNK) as $chunk) {
            ImportProduct::query()->insert($chunk);
        }
        foreach (array_chunk($problems, self::CHUNK) as $chunk) {
            ImportProblem::query()->insert($chunk);
        }

        return $job->fill(['columns' => $columns, 'ignored_columns' => $ignored, 'rows' => count($rows)]);
    }

    /** @return array{0: list<string>, 1: list<string>, 2: list<array{line: int, cells: array<string, string>}>} */
    private function rows(string $contents): array
    {
        if (! mb_check_encoding($contents, 'UTF-8') || str_contains($contents, "\0")) {
            throw FileJobException::badFile('This file can\'t be read. In Excel pick "Save as" and then "CSV UTF-8 (Comma delimited)".');
        }

        $known = ProductColumns::of(($this->context)())->all;
        $header = null;
        $rows = [];
        $max = (int) config('catalog.files.max_import_rows');
        foreach (Csv::read($contents) as $line => $cells) {
            if ($header === null) {
                $header = $this->header($cells, $known);

                continue;
            }
            $row = [];
            foreach ($header as $place => $column) {
                if (in_array($column, $known, true)) {
                    $row[$column] = $cells[$place] ?? '';
                }
            }
            if (implode('', $row) === '' || str_starts_with($row['name'] ?? '', ImportTemplate::EXAMPLE)) {
                continue;
            }
            $rows[] = ['line' => $line, 'cells' => $row];
            if (count($rows) > $max) {
                throw FileJobException::badFile('This file has more than '.number_format($max).' lines. Split it into smaller files.');
            }
        }
        if ($rows === []) {
            throw FileJobException::badFile('This file has no products. Fill in the lines below the column names.');
        }

        /** @var array<int, string> $header */
        return [
            array_values(array_intersect($header, $known)),
            array_values(array_unique(array_diff($header, $known, ProductColumns::REPORT, ['']))),
            $rows,
        ];
    }

    /**
     * @param  list<string>  $cells
     * @param  list<string>  $known
     * @return array<int, string> place => column
     */
    private function header(array $cells, array $known): array
    {
        $header = array_map(fn (string $cell): string => mb_substr((string) preg_replace('/[\s-]+/', '_', mb_strtolower($cell)), 0, 80), $cells);
        $used = array_values(array_intersect($header, $known));
        if (array_intersect($used, ['name', 'product_number', 'sku']) === []) {
            throw FileJobException::badFile('The first line must have the column names, with at least name, product_number or sku. Start from our template.');
        }
        $twice = array_keys(array_filter(array_count_values($used), fn (int $times): bool => $times > 1));
        if ($twice !== []) {
            throw FileJobException::badFile("The column {$twice[0]} is in the file twice.");
        }

        return $header;
    }

    /**
     * @param  list<array{line: int, cells: array<string, string>}>  $rows
     * @return list<LineGroup>
     */
    private function group(array $rows, bool $mayChange): array
    {
        $numbers = [];
        $skus = [];
        foreach ($rows as $row) {
            $numbers[] = self::number($row['cells']['product_number'] ?? '');
            $skus[] = self::sku($row);
        }
        $byNumber = [];
        foreach (array_chunk(array_unique(array_filter($numbers)), 1000) as $chunk) {
            $byNumber += Product::query()->whereIn('number', $chunk)->toBase()->pluck('id', 'number')->all();
        }
        $bySku = [];
        foreach (array_chunk(array_unique(array_filter($skus)), 1000) as $chunk) {
            $bySku += ProductVariant::query()->whereIn('sku', array_map(strval(...), $chunk))->toBase()->pluck('product_id', 'sku')->all();
        }

        $brands = $this->brandsByName($rows);
        /** @var array<string, LineGroup> $groups */
        $groups = [];
        foreach ($rows as $index => $row) {
            $cells = $row['cells'];
            $written = $cells['product_number'] ?? '';
            $name = $cells['name'] ?? '';
            $ofSku = $skus[$index] === null ? null : ($bySku[$skus[$index]] ?? null);
            $productId = $written === '' ? $ofSku : ($byNumber[$numbers[$index] ?? 0] ?? null);

            $key = match (true) {
                $productId !== null => "saved {$productId}",
                $written !== '', $name === '' => "line {$row['line']}",
                default => 'new '.mb_strtolower($name).'|'.$this->brandOf($row, $brands),
            };
            $group = $groups[$key] ??= new LineGroup($productId);
            $group->add($row);

            if ($written !== '' && $productId === null) {
                $group->problem($row, 'product_number', 'No product has this number. Leave it empty for a new product.');
            } elseif ($productId === null && $name === '') {
                $group->problem($row, 'name', 'Fill in the name, or the number of a product that is in the catalog.');
            } elseif ($ofSku !== null && $ofSku !== $productId) {
                $group->problem($row, 'sku', 'This SKU belongs to another product.');
            } elseif ($productId !== null && ! $mayChange) {
                $group->problem($row, $written === '' ? 'sku' : 'product_number', 'This product is in the catalog already. To change it, import the file with "Add and change".');
            }
        }

        $this->findDoubleCodes($groups);

        return array_values($groups);
    }

    /**
     * @param  list<array{line: int, cells: array<string, string>}>  $rows
     * @return array<string, list<string>> name => the brands it has in the file
     */
    private function brandsByName(array $rows): array
    {
        $brands = [];
        foreach ($rows as $row) {
            $brand = FindBrandsByName::key($row['cells']['brand'] ?? '');
            if ($brand !== '') {
                $brands['n'.mb_strtolower($row['cells']['name'] ?? '')][$brand] = $brand;
            }
        }

        return array_map(array_values(...), $brands);
    }

    /**
     * An empty brand means the one on the other lines with this name, unless there are several.
     *
     * @param  array{line: int, cells: array<string, string>}  $row
     * @param  array<string, list<string>>  $brands
     */
    private function brandOf(array $row, array $brands): string
    {
        $brand = FindBrandsByName::key($row['cells']['brand'] ?? '');
        $others = $brands['n'.mb_strtolower($row['cells']['name'] ?? '')] ?? [];

        return $brand === '' && count($others) === 1 ? $others[0] : $brand;
    }

    /**
     * The same new SKU or barcode in two products of the file. Inside one product the form finds it.
     *
     * @param  array<string, LineGroup>  $groups
     */
    private function findDoubleCodes(array $groups): void
    {
        $seen = ['sku' => [], 'barcode' => []];
        foreach ($groups as $key => $group) {
            foreach ($group->rows as $row) {
                $barcode = str_replace(' ', '', $row['cells']['barcode'] ?? '');
                $codes = ['sku' => self::sku($row), 'barcode' => ctype_digit($barcode) ? PackSizeRules::barcodeKey($barcode) : null];
                foreach ($codes as $column => $code) {
                    if ($code === null) {
                        continue;
                    }
                    // A letter in front, else PHP makes a number of the key.
                    [$firstKey, $firstLine] = $seen[$column]["c{$code}"] ??= [$key, $row['line']];
                    if ($firstKey !== $key) {
                        $group->problem($row, $column, "Line {$firstLine} has the same for another product.");
                    }
                }
            }
        }
    }

    /** "PR-000482" or "482" => 482 */
    private static function number(string $cell): ?int
    {
        return preg_match('/\A(?:pr-)?0*(\d{1,9})\z/i', $cell, $match) === 1 ? (int) $match[1] : null;
    }

    /** @param  array{line: int, cells: array<string, string>}  $row */
    private static function sku(array $row): ?string
    {
        $sku = strtoupper((string) preg_replace('/\s+/', '', $row['cells']['sku'] ?? ''));

        return $sku === '' ? null : $sku;
    }
}
