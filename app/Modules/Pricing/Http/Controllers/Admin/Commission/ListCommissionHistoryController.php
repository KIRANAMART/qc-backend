<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Commission;

use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Pricing\Application\Settings\ListSettingHistory;
use App\Modules\Pricing\Application\Settings\SettingHistoryLine;
use App\Modules\Pricing\Domain\Models\SettingChange;
use App\Modules\Pricing\Http\Requests\Admin\Commission\ListCommissionHistoryRequest;
use App\Modules\Pricing\Http\Resources\Settings\CommissionChangeResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Commission
 */
final class ListCommissionHistoryController
{
    /**
     * List changes of the commission.
     *
     * Newest first, 50 at a time; go on with meta.next_cursor. Needs permission finance.commission.view and the "All cities" scope.
     */
    public function __invoke(ListCommissionHistoryRequest $request, ListSettingHistory $list, FindsVendorShops $vendors): AnonymousResourceCollection
    {
        $page = $list->ofCommission($request->vendorId(), $request->integer('per_page', 50));
        $shops = $vendors->byIds(array_values(array_filter(array_map(fn (SettingChange $change): ?string => $change->scope_id, $page->items()))));

        return CommissionChangeResource::collection($page->through(fn (SettingChange $change): SettingHistoryLine => new SettingHistoryLine($change, vendor: $shops[(string) $change->scope_id] ?? null)));
    }
}
