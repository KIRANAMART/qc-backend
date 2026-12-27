<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Application\Brands\FindBrandsByName;
use App\Modules\Catalog\Application\FileJobs\ProductColumns;
use App\Modules\Catalog\Application\Products\ProductContext;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\TaxClass;

/**
 * Names in a file to ids in the catalog. Loaded once per run of the job, so 5,000 lines don't ask for the same brand
 * 5,000 times; ProductRules looks again when a product is saved.
 */
final class ImportCatalog
{
    public readonly ProductColumns $columns;

    /** @var array<string, array{id: string, name: string}> */
    private array $brands = [];

    /** @var array<string, array{id: string, name: string}> */
    private array $taxClasses = [];

    /** @var array<string, array{id: string, name: string}> path in lower case */
    private array $categories = [];

    public function __construct(public readonly ProductContext $context)
    {
        $this->columns = ProductColumns::of($context);
        foreach (Brand::query()->toBase()->get(['id', 'name']) as $brand) {
            $this->brands[FindBrandsByName::key((string) $brand->name)] = ['id' => (string) $brand->id, 'name' => (string) $brand->name];
        }
        foreach (TaxClass::query()->toBase()->get(['id', 'name']) as $taxClass) {
            $this->taxClasses[self::key((string) $taxClass->name)] = ['id' => (string) $taxClass->id, 'name' => (string) $taxClass->name];
        }
        foreach ($context->tree->inOrder() as $category) {
            $path = implode(' > ', array_map(fn (Category $step): string => $step->name, $context->tree->path($category)));
            $this->categories[self::key($path)] = ['id' => $category->id, 'name' => $path];
        }
    }

    public function brandId(string $name): string
    {
        return $this->brands[FindBrandsByName::key($name)]['id']
            ?? throw new CellProblem('No brand has this name.'.$this->suggestion($name, $this->brands, 'Add it under Brands first, or write "No brand".'));
    }

    public function taxClassId(string $name): string
    {
        return $this->taxClasses[self::key($name)]['id']
            ?? throw new CellProblem('No tax class has this name.'.$this->suggestion($name, $this->taxClasses, 'Copy the name from Tax and HSN.'));
    }

    public function categoryId(string $path): string
    {
        return $this->categories[self::key($path)]['id']
            ?? throw new CellProblem('No category has this path.'.$this->suggestion($path, $this->categories, 'Write every step, like "Dairy > Milk".'));
    }

    /** @return list<string> ids of the images with these file names */
    public function imageIds(string $files): array
    {
        $names = array_values(array_filter(array_map(trim(...), explode(';', $files)), fn (string $name): bool => $name !== ''));
        $found = Image::query()->toBase()
            ->whereRaw('lower(file_name) in ('.implode(',', array_fill(0, max(1, count($names)), 'lower(?)')).')', $names === [] ? [''] : $names)
            ->get(['id', 'file_name'])->groupBy(fn (object $image): string => self::key((string) $image->file_name));

        return array_map(function (string $name) use ($found): string {
            $images = $found->get(self::key($name));

            return match (true) {
                $images === null => throw new CellProblem("{$name} is not in the media library. Upload it there first."),
                $images->count() > 1 => throw new CellProblem("{$images->count()} images are called {$name}. Give the right one its own name in the media library."),
                default => (string) $images->first()?->id,
            };
        }, $names);
    }

    private static function key(string $text): string
    {
        return mb_strtolower((string) preg_replace(['/\s*>\s*/u', '/\s+/u'], [' > ', ' '], trim($text)));
    }

    /**
     * @param  array<string, array{id: string, name: string}>  $known
     */
    private function suggestion(string $written, array $known, string $otherwise): string
    {
        $best = null;
        $bestScore = 75.0;
        $key = self::key($written);
        foreach ($known as $name => $row) {
            similar_text($key, (string) $name, $percent);
            if ($percent >= $bestScore) {
                [$best, $bestScore] = [$row['name'], $percent];
            }
        }

        return $best === null ? " {$otherwise}" : " Did you mean \"{$best}\"?";
    }
}
