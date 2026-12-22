<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Partners\Domain\Models\Vendor;
use Illuminate\Support\Facades\DB;

/** A shop name is unique in its city, ignoring case. Call it inside the transaction that saves the name. */
final class ShopNames
{
    public function takenByAnother(Vendor $vendor, string $name): bool
    {
        if (mb_strtolower($name) === mb_strtolower($vendor->shop_name)) {
            return false;
        }

        // Two vendors of a city can't take the same name at the same moment: the second waits here.
        DB::statement('select pg_advisory_xact_lock(hashtextextended(?, 0))', ["partners.vendor_names.{$vendor->city_id}"]);

        return Vendor::query()
            ->where('city_id', $vendor->city_id)
            ->whereKeyNot($vendor->id)
            ->whereRaw('lower(shop_name) = lower(?)', [$name])
            ->exists();
    }
}
