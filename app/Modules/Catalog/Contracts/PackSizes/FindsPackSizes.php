<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\PackSizes;

/** Pack sizes of the catalog for modules that keep something about them, like prices (KAN-441) and stock (KAN-84). */
interface FindsPackSizes
{
    /**
     * @param  list<string>  $ids
     * @return array<string, PackSize> pack size id => pack size, drafts and hidden ones too; unknown ids are left out
     */
    public function byIds(array $ids): array;

    /** @return list<string> ids, products A to Z and then in the order of the sizes */
    public function search(PackSizeSearch $search): array;

    /**
     * @param  list<string>  $skus
     * @return array<string, string> SKU => pack size id; unknown ones are left out
     */
    public function idsBySku(array $skus): array;

    /**
     * Pictures for a list on the screen.
     *
     * @param  list<string>  $ids
     * @return array<string, array{thumb: string, card: string, full: string}> pack size id => addresses; without a picture it is left out
     */
    public function pictures(array $ids): array;
}
