<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\Stock;

use App\Modules\Inventory\Application\VendorStock\SaveListingLevels;
use App\Modules\Inventory\Http\Requests\Vendor\SaveListingLevelsRequest;
use Illuminate\Http\JsonResponse;

/**
 * @tags My stock
 */
final class SaveListingLevelsController
{
    /**
     * Set low stock levels.
     *
     * Up to 100 at once, all or nothing: 404 LISTING_NOT_FOUND, 409 LISTING_STOPPED. Also when your stock is in our dark stores, then
     * the level is for all stores together. Needs permission inventory.manage.
     */
    public function __invoke(SaveListingLevelsRequest $request, SaveListingLevels $save): JsonResponse
    {
        return response()->json(['data' => [
            // Products with the new level, at all locations.
            'saved' => $save($request->levels(), $request->boolean('all_locations')),
        ]]);
    }
}
