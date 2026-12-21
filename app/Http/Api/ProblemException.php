<?php

declare(strict_types=1);

namespace App\Http\Api;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * An HTTP error with its own stable problem+json "code" (doc 07), e.g. ACCOUNT_LOCKED.
 * Modules extend or throw this for business errors; ProblemRenderer uses problemCode().
 */
class ProblemException extends HttpException
{
    /**
     * @param  array<string, string>  $headers
     */
    public function __construct(
        int $status,
        private readonly string $problemCode,
        string $detail,
        array $headers = [],
    ) {
        parent::__construct($status, $detail, null, $headers);
    }

    public function problemCode(): string
    {
        return $this->problemCode;
    }
}
