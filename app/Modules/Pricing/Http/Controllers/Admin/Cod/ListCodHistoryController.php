<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Cod;

use App\Modules\Pricing\Application\Settings\ListSettingHistory;
use App\Modules\Pricing\Application\Settings\SettingHistoryLine;
use App\Modules\Pricing\Application\Settings\SettingPlaces;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Enums\SettingSubject;
use App\Modules\Pricing\Domain\Models\SettingChange;
use App\Modules\Pricing\Http\Requests\Admin\Cod\ListCodHistoryRequest;
use App\Modules\Pricing\Http\Resources\Settings\CodChangeResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Cash on delivery
 */
final class ListCodHistoryController
{
    /**
     * List changes of cash on delivery.
     *
     * Newest first, 50 at a time; go on with meta.next_cursor. Only the default and your cities. Needs permission pricing.fees.view.
     */
    public function __invoke(ListCodHistoryRequest $request, ListSettingHistory $list, SettingPlaces $places): AnonymousResourceCollection
    {
        $city = $request->cityId();
        $names = $places->byId();

        return CodChangeResource::collection($list->ofPlaces(SettingSubject::Cod, $city === null ? null : RuleScope::City, $city, $request->integer('per_page', 50))
            ->through(fn (SettingChange $change): SettingHistoryLine => new SettingHistoryLine($change, place: $names[(string) $change->scope_id] ?? null)));
    }
}
