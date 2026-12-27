<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Files;

use App\Modules\Pricing\Application\Files\PriceFileAccess;
use App\Modules\Pricing\Domain\Enums\PriceFileStatus;
use App\Modules\Pricing\Http\Requests\PageRequest;
use App\Modules\Pricing\Http\Resources\PriceFileResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Price files
 */
final class ListPriceFilesController
{
    /**
     * List the price files.
     *
     * Of the last 90 days, newest first. Without the "All cities" scope only your own. Needs permission pricing.price-list.edit.
     */
    public function __invoke(PageRequest $request, PriceFileAccess $access): AnonymousResourceCollection
    {
        return PriceFileResource::collection($access->visible()->where('status', '<>', PriceFileStatus::Uploading)->orderByDesc('number')->paginate($request->perPage())->withQueryString());
    }
}
