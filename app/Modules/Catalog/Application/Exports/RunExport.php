<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Exports;

use App\Modules\Catalog\Application\FileJobs\Csv;
use App\Modules\Catalog\Application\FileJobs\JobFiles;
use App\Modules\Catalog\Application\FileJobs\MoveFileJob;
use App\Modules\Catalog\Application\FileJobs\ProductCells;
use App\Modules\Catalog\Application\FileJobs\ProductColumns;
use App\Modules\Catalog\Application\FileJobs\TellStarter;
use App\Modules\Catalog\Application\Products\LoadProductContext;
use App\Modules\Catalog\Application\Products\ProductContext;
use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Domain\Models\Product;

/** Writes the file in one go: 50,000 lines fit in the time of one job. */
final class RunExport
{
    private const CHUNK = 500;

    public function __construct(
        private readonly ExportedProducts $products,
        private readonly LoadProductContext $context,
        private readonly JobFiles $files,
        private readonly MoveFileJob $move,
        private readonly TellStarter $tell,
    ) {}

    public function __invoke(FileJob $job): void
    {
        $job->update(['worked_at' => now()]);
        $filters = ExportFilters::fromArray($job->options);
        $context = ($this->context)();
        $columns = ProductColumns::of($context);
        $header = $filters->onlyPrices ? ProductColumns::PRICES : $columns->all;

        $file = tmpfile() ?: throw new \RuntimeException('No room for an export file.');
        Csv::start($file);
        Csv::add($file, $header);
        $products = 0;
        $rows = 0;
        foreach ($this->products->query($filters)->with(['brand', 'taxClass', 'variants', 'answers', 'images.image'])->lazyById(self::CHUNK) as $product) {
            $products++;
            foreach ($this->lines($product, fn (array $cells): array => array_map(fn (string $column): string => $cells[$column] ?? '', $header), $context, $columns) as $line) {
                Csv::add($file, $line);
                $rows++;
            }
        }
        rewind($file);
        $this->files->save($job, JobFiles::FILE, $file);
        if (is_resource($file)) {
            fclose($file);
        }

        $done = ($this->move)($job, [FileJobStatus::Running], FileJobStatus::Done, ['finished_at' => now(), 'has_file' => true, 'rows' => $rows, 'counts' => ['products' => $products]]);
        if ($done !== null) {
            $this->tell->about($done);
        }
    }

    /**
     * @param  callable(array<string, string>): list<string>  $pick
     * @return list<list<string>>
     */
    private function lines(Product $product, callable $pick, ProductContext $context, ProductColumns $columns): array
    {
        $cells = ProductCells::ofProduct($product, $context, $columns);
        if ($product->variants->isEmpty()) {
            return [$pick($cells)];
        }

        return array_values($product->variants->map(fn ($variant): array => $pick([...$cells, ...ProductCells::ofPackSize($product, $variant, $context, $columns)]))->all());
    }
}
