<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Identity\Contracts\FindsVendorPeople;
use App\Modules\Identity\Contracts\VendorPerson;
use App\Modules\Inventory\Domain\Models\StockFile;
use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Partners\Contracts\VendorShop;

/** For the job, where nobody is signed in: may the person who started the file still change the stock of the shop? */
final class FindFileOwner
{
    public function __construct(
        private readonly FindsVendorShops $shops,
        private readonly FindsVendorPeople $people,
    ) {}

    /** Null = not any more: the shop is suspended or keeps its stock with us now, or the login is switched off. */
    public function shopOf(StockFile $file): ?VendorShop
    {
        $shop = $this->shops->byIds([$file->vendor_id])[$file->vendor_id] ?? null;
        $person = array_find($this->people->ofVendor($file->vendor_id), fn (VendorPerson $person): bool => $person->id === $file->created_by_id);
        $may = $shop?->active === true && $shop->usesOwnLocations && $person?->status === 'active' && in_array($person->role, ['owner', 'manager'], true);

        return $may ? $shop : null;
    }
}
