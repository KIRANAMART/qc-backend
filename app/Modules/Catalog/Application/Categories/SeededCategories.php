<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

/** What SeedStarterCategories did. */
final class SeededCategories
{
    public int $added = 0;

    /** Were there already, also under another name or in another place. */
    public int $kept = 0;

    /** @var array<string, string> name => why it was left out, together with everything below it */
    public array $leftOut = [];
}
