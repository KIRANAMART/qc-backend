<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Inventory\Application\VendorStock\ListingStock;
use App\Modules\Inventory\Domain\Models\StockFile;

/** Which product of the location each line is about, by SKU or barcode. */
final class MatchStockLines
{
    public function __construct(private readonly FindsPackSizes $packSizes) {}

    /**
     * @param  array<int, array<string, string>>  $lines
     * @param  array<string, ListingStock>  $stock  what the vendor sells at this location
     * @return array<int, ListingStock|CellProblem> line => product, or what is wrong
     */
    public function __invoke(StockFile $file, array $lines, array $stock): array
    {
        [$bySku, $byBarcode] = $this->codes($stock);
        $found = $linesOf = [];
        foreach ($lines as $line => $cells) {
            $code = self::code($cells['sku']);
            $match = $bySku[$code] ?? null;
            $same = $match === null ? ($byBarcode[$code] ?? []) : [$match];
            $found[$line] = match (true) {
                $code === '' => new CellProblem('sku', 'Fill in the SKU'),
                // The same answer for a product that is not there and one of another shop.
                $same === [] => new CellProblem('sku', "You don't sell this at {$file->location_name}"),
                count($same) > 1 => new CellProblem('sku', 'Several of your products have this barcode. Use the SKU'),
                default => $same[0],
            };
            if ($found[$line] instanceof ListingStock) {
                $linesOf[$found[$line]->listing->id][] = $line;
            }
        }
        foreach ($linesOf as $same) {
            foreach (count($same) > 1 ? $same : [] as $line) {
                $found[$line] = new CellProblem('sku', 'Line '.array_values(array_diff($same, [$line]))[0].' has the same product. Keep one of them');
            }
        }

        return $found;
    }

    /**
     * @param  array<string, ListingStock>  $stock
     * @return array{0: array<string, ListingStock>, 1: array<string, list<ListingStock>>}
     */
    private function codes(array $stock): array
    {
        $bySku = $byBarcode = [];
        foreach (array_chunk($stock, 1000) as $some) {
            $packSizes = $this->packSizes->byIds(array_map(fn (ListingStock $one): string => $one->listing->packSizeId, $some));
            foreach ($some as $one) {
                $packSize = $packSizes[$one->listing->packSizeId];
                $bySku[self::code($packSize->sku)] = $one;
                if ($packSize->barcode !== null) {
                    $byBarcode[self::code($packSize->barcode)][] = $one;
                }
            }
        }

        return [$bySku, $byBarcode];
    }

    private static function code(string $cell): string
    {
        return mb_strtoupper((string) preg_replace('/\s+/', '', $cell));
    }
}
