<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\ServiceRequests;

use App\Http\Api\ProblemException;

final class ServiceRequestException extends ProblemException
{
    public static function alreadyServed(): self
    {
        return new self(409, 'PLACE_ALREADY_SERVED', 'Good news: we already deliver here.');
    }
}
