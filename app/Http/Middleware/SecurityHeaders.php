<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Api\ApiGroup;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers on every response (doc 09). API and probe responses are JSON only,
 * so they also get a CSP that blocks everything (the docs UI and web pages keep their scripts).
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'no-referrer',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        if (ApiGroup::isApiRequest($request)) {
            $headers['Content-Security-Policy'] = "default-src 'none'; frame-ancestors 'none'";
        }

        if (app()->environment('production', 'staging')) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            $response->headers->set($name, $value, replace: false);
        }

        return $response;
    }
}
