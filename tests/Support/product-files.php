<?php

declare(strict_types=1);

use App\Modules\Catalog\Application\FileJobs\Csv;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

const IMPORTS = '/admin/v1/catalog/imports';
const EXPORTS = '/admin/v1/catalog/exports';

/** @param  list<array<string, string|int>>  $rows  column => cell */
function csvOf(array $rows): string
{
    $columns = array_keys(array_merge(...$rows));

    return Csv::write([$columns, ...array_map(fn (array $row): array => array_map(fn (string $column): string => (string) ($row[$column] ?? ''), $columns), $rows)]);
}

/** @return list<array<string, string>> column => cell */
function rowsOf(string $csv): array
{
    $lines = array_values(iterator_to_array(Csv::read($csv)));

    return array_map(fn (array $line): array => array_combine($lines[0], $line), array_slice($lines, 1));
}

/** Sends the file and asks for the check. In tests the queue runs at once. */
function checkFile(TestCase $staff, string $csv, string $mode = 'add_and_change', string $name = 'products.csv'): TestResponse
{
    $upload = $staff->postJson(IMPORTS, ['file_name' => $name, 'size_bytes' => 100, 'mode' => $mode])->assertCreated()->json('data');
    test()->call('PUT', $upload['url'], content: $csv)->assertSuccessful();

    return $staff->postJson(IMPORTS."/{$upload['id']}/check");
}

/** Check and start. @return array<string, mixed> the import when it is done */
function importFile(TestCase $staff, string $csv, string $mode = 'add_and_change'): array
{
    $id = checkFile($staff, $csv, $mode)->assertOk()->json('data.id');
    $staff->postJson(IMPORTS."/{$id}/start")->assertOk();

    return $staff->getJson(IMPORTS."/{$id}")->assertOk()->json('data');
}

/** @return array<string, string> "line.column" => message */
function importProblems(TestCase $staff, string $id): array
{
    $problems = [];
    foreach ($staff->getJson(IMPORTS."/{$id}/products?show=left_out&per_page=100")->assertOk()->json('data') as $product) {
        foreach ($product['problems'] as $problem) {
            $problems["{$problem['line']}.{$problem['column']}"] = $problem['message'];
        }
    }

    return $problems;
}

/** @return list<array<string, string>> the file behind a link */
function downloadRows(TestCase $staff, string $url): array
{
    return rowsOf(test()->get($staff->getJson($url)->assertOk()->json('data.url'))->assertOk()->streamedContent());
}

/** @return array<string, string> a line of a packed food, ready to sell */
function milkLine(array $cells = []): array
{
    return [
        'name' => 'Toned milk', 'brand' => 'Amul', 'category' => 'All Milk > Milk', 'sold_as' => 'packed', 'status' => 'active', 'tax_class' => 'GST 5 milk', 'food_type' => 'Veg',
        'storage' => 'Chilled', 'shelf_life_days' => '2', 'country_of_origin' => 'India', 'maker_role' => 'manufacturer', 'maker' => 'Test Dairy, Pune', 'customer_care' => '+91 80000 00000',
        'fssai' => '10012011000123', 'ingredients' => 'Milk', 'image_files' => 'milk.jpg', 'size' => '500', 'unit' => 'ml', 'mrp' => '28', ...$cells,
    ];
}
