<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Limits;

use App\Modules\Pricing\Application\Limits\ListLimits;
use App\Modules\Pricing\Application\Limits\SaveLimit;
use App\Modules\Pricing\Http\Requests\Admin\Limits\CreateLimitRequest;
use App\Modules\Pricing\Http\Resources\LimitResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Vendor price limits
 */
final class CreateLimitController
{
    /**
     * Add a limit for a category.
     *
     * Also for everything below it. Prices vendors have already stay until they change them. 409 PRICE_LIMIT_EXISTS. Needs
     * permission pricing.rules.create and the "All cities" scope.
     *
     * @status 201
     */
    public function __invoke(CreateLimitRequest $request, SaveLimit $save, ListLimits $list): JsonResponse
    {
        $limit = $save->create($request->categoryId(), (int) $request->validated('max_discount_percent'));

        return (new LimitResource($list($limit)[0]))->response()->setStatusCode(201);
    }
}
