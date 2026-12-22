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
     * @param  array<string, mixed>  $extensions  extra members of the problem body (RFC 9457), e.g. which stores overlap
     */
    public function __construct(
        int $status,
        private readonly string $problemCode,
        string $detail,
        array $headers = [],
        private readonly array $extensions = [],
    ) {
        parent::__construct($status, $detail, null, $headers);
    }

    public function problemCode(): string
    {
        return $this->problemCode;
    }

    /** @return array<string, mixed> */
    public function extensions(): array
    {
        return $this->extensions;
    }
}
