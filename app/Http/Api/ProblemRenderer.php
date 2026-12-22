<?php

declare(strict_types=1);

namespace App\Http\Api;

use App\Http\Middleware\AssignRequestId;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renders API errors as RFC 9457 problem+json with a stable "code" (doc 07):
 *
 * { "type": "...", "title": "...", "status": 429, "code": "RATE_LIMITED",
 *   "detail": "...", "request_id": "req_...", "errors": [...] }
 */
final class ProblemRenderer
{
    public const CONTENT_TYPE = 'application/problem+json';

    /** Codes from doc 07 "Standard error codes"; other statuses fall back to their HTTP name. */
    private const CODES = [
        400 => 'VALIDATION_FAILED',
        401 => 'UNAUTHENTICATED',
        403 => 'FORBIDDEN',
        404 => 'NOT_FOUND',
        429 => 'RATE_LIMITED',
        503 => 'DEPENDENCY_UNAVAILABLE',
    ];

    /** Returns null for non-API requests so Laravel renders them as usual. */
    public static function render(Throwable $e, Request $request): ?JsonResponse
    {
        if (! ApiGroup::isApiRequest($request) || $e instanceof HttpResponseException) {
            return null;
        }

        [$status, $headers, $detail, $errors] = self::describe($e);

        $body = [
            'type' => 'about:blank',
            'title' => Response::$statusTexts[$status] ?? 'Error',
            'status' => $status,
            'code' => $e instanceof ProblemException
                ? $e->problemCode()
                : (self::CODES[$status] ?? Str::upper(Str::snake(Str::camel(Response::$statusTexts[$status] ?? 'Error')))),
            'detail' => $detail,
            'request_id' => AssignRequestId::current($request),
        ];

        if ($e instanceof ProblemException) {
            // Extensions never replace the standard members.
            $body += $e->extensions();
        }

        if ($errors !== []) {
            $body['errors'] = $errors;
        }

        if ($status >= 500 && config('app.debug')) {
            $body['debug'] = ['exception' => $e::class, 'message' => $e->getMessage()];
        }

        return new JsonResponse($body, $status, [...$headers, 'Content-Type' => self::CONTENT_TYPE]);
    }

    /**
     * @return array{0: int, 1: array<string, string>, 2: string, 3: list<array{field: string, message: string}>}
     */
    private static function describe(Throwable $e): array
    {
        return match (true) {
            $e instanceof ValidationException => [400, [], 'The request has invalid fields.', self::fieldErrors($e)],
            $e instanceof AuthenticationException => [401, [], 'Sign in to continue.', []],
            $e instanceof ThrottleRequestsException => [
                429,
                self::stringHeaders($e->getHeaders()),
                'Too many requests. Try again after '.($e->getHeaders()['Retry-After'] ?? 60).' seconds.',
                [],
            ],
            $e instanceof HttpExceptionInterface => [
                $e->getStatusCode(),
                self::stringHeaders($e->getHeaders()),
                $e->getStatusCode() === 404 ? 'The resource was not found.' : ($e->getMessage() ?: (Response::$statusTexts[$e->getStatusCode()] ?? 'Error')),
                [],
            ],
            default => [500, [], 'Something went wrong. Quote the request_id when you contact support.', []],
        };
    }

    /** @return list<array{field: string, message: string}> */
    private static function fieldErrors(ValidationException $e): array
    {
        $errors = [];

        foreach ($e->errors() as $field => $messages) {
            foreach ($messages as $message) {
                $errors[] = ['field' => (string) $field, 'message' => (string) $message];
            }
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $headers
     * @return array<string, string>
     */
    private static function stringHeaders(array $headers): array
    {
        return array_map(fn (mixed $value): string => is_scalar($value) ? (string) $value : '', $headers);
    }
}
