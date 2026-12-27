<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\TaxClasses;

use App\Modules\Catalog\Application\TaxClasses\GstRates;
use App\Modules\Catalog\Application\TaxClasses\ListTaxClasses;
use App\Modules\Catalog\Http\Requests\Admin\TaxClasses\ListTaxClassesRequest;
use App\Modules\Catalog\Http\Resources\TaxClassResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Tax classes
 */
final class ListTaxClassesController
{
    /**
     * List tax classes.
     *
     * Search by name or start of the HSN code; filter by rate; sort by name (default) or HSN code; 20 per page (max
     * 100). meta.gst_rates has the rates you can pick. Needs permission catalog.tax.view.
     */
    public function __invoke(ListTaxClassesRequest $request, ListTaxClasses $list): AnonymousResourceCollection
    {
        return TaxClassResource::collection($list($request->filters()))->additional(['meta' => [
            /** @var list<float> Percent. */
            'gst_rates' => GstRates::allowed(),
        ]]);
    }
}
