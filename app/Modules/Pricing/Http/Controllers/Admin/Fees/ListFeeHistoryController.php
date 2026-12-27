<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Fees;

use App\Modules\Pricing\Application\Settings\ListSettingHistory;
use App\Modules\Pricing\Application\Settings\SettingHistoryLine;
use App\Modules\Pricing\Application\Settings\SettingPlaces;
use App\Modules\Pricing\Domain\Models\SettingChange;
use App\Modules\Pricing\Http\Requests\Admin\Fees\ListFeeHistoryRequest;
use App\Modules\Pricing\Http\Resources\Settings\FeeChangeResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Fees
 */
final class ListFeeHistoryController
{
    /**
     * List changes of the fees.
     *
     * Newest first, 50 at a time; go on with meta.next_cursor. Only the default and your cities and stores. Needs permission
     * pricing.fees.view.
     */
    public function __invoke(ListFeeHistoryRequest $request, ListSettingHistory $list, SettingPlaces $places): AnonymousResourceCollection
    {
        $names = $places->byId();

        return FeeChangeResource::collection($list->ofPlaces($request->subject(), $request->scopeType(), $request->scopeId(), $request->perPage())
            ->through(fn (SettingChange $change): SettingHistoryLine => new SettingHistoryLine($change, place: $names[(string) $change->scope_id] ?? null)));
    }
}
