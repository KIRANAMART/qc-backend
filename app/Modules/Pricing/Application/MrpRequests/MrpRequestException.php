<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\MrpRequests;

use App\Http\Api\ProblemException;
use App\Modules\Pricing\Domain\Models\MrpRequest;
use App\Support\Money\Rupees;

/** Business rule errors of requests for a new MRP. */
final class MrpRequestException extends ProblemException
{
    public static function notHigher(int $mrpPaise): self
    {
        return new self(409, 'MRP_NOT_HIGHER', 'Must be more than '.Rupees::text($mrpPaise).', the MRP in our catalog. For a lower MRP, call partner support.', extensions: ['mrp_paise' => $mrpPaise]);
    }

    public static function loose(): self
    {
        return new self(409, 'MRP_NOT_PRINTED', 'Loose items have no printed MRP. Call partner support to change the highest price.');
    }

    public static function waiting(): self
    {
        return new self(409, 'MRP_REQUEST_WAITING', 'You asked for a new MRP of this product already. We answer by SMS.');
    }

    public static function decided(MrpRequest $request): self
    {
        return new self(409, 'MRP_REQUEST_DECIDED', ($request->decided_by_name ?? 'Someone else')." already {$request->status->value} this request.",
            extensions: ['request_status' => $request->status->value, 'decided_by' => $request->decided_by_name]);
    }
}
