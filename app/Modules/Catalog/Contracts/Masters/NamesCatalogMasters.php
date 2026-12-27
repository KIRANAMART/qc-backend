<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Masters;

/** Names of categories and brands for records of other modules that only hold an id (KAN-441). */
interface NamesCatalogMasters
{
    /**
     * @param  list<string>  $ids
     * @return array<string, string> category id => name; unknown ids are left out
     */
    public function categories(array $ids): array;

    /**
     * @param  list<string>  $ids
     * @return array<string, string> brand id => name; unknown ids are left out
     */
    public function brands(array $ids): array;
}
