<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Domain\Models\Category;

/** Writes the positions 1, 2, 3... It leaves version and last change alone: an open edit form stays valid. */
final class NumberCategories
{
    /** @param  iterable<Category>  $siblings  in their new order */
    public function __invoke(iterable $siblings): void
    {
        $position = 0;
        foreach ($siblings as $sibling) {
            $position++;
            if ($sibling->position !== $position) {
                Category::query()->whereKey($sibling->id)->toBase()->update(['position' => $position]);
            }
        }
    }
}
