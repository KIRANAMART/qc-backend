<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * X-Request-Id (doc 07 "Tracing"): accept a safe incoming id (from the gateway or the admin
 * proxy) or create one, put it in the log context and queued jobs, and return it on every response.
 */
final class AssignRequestId
{
    public const HEADER = 'X-Request-Id';

    private const ATTRIBUTE = 'request_id';

    /** Letters, digits, dot, dash, underscore; 8 to 128 chars. Anything else is replaced. */
    private const SAFE_ID = '/\A[A-Za-z0-9._-]{8,128}\z/';

    public function handle(Request $request, Closure $next): Response
    {
        $incoming = (string) $request->headers->get(self::HEADER, '');
        $id = preg_match(self::SAFE_ID, $incoming) === 1 ? $incoming : 'req_'.Str::lower((string) Str::ulid());

        $request->headers->set(self::HEADER, $id);
        $request->attributes->set(self::ATTRIBUTE, $id);
        Context::add('request_id', $id);

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set(self::HEADER, $id);

        return $response;
    }

    /** The id of the current request (also used in problem+json bodies). */
    public static function current(Request $request): ?string
    {
        $id = $request->attributes->get(self::ATTRIBUTE);

        return is_string($id) ? $id : null;
    }
}
