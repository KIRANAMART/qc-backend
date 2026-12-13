<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin login for the Horizon dashboard (KAN-45) until the backend has admin users (Identity module).
 * Outside "local" the browser must send HORIZON_ADMIN_USER / password matching HORIZON_ADMIN_PASSWORD_HASH (bcrypt).
 * No credentials configured = nobody gets in.
 */
final class HorizonBasicAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('local') || self::allows($request)) {
            return $next($request);
        }

        return response('Unauthorized', 401, ['WWW-Authenticate' => 'Basic realm="Horizon", charset="UTF-8"']);
    }

    public static function allows(Request $request): bool
    {
        $user = (string) config('horizon.admin.user');
        $hash = (string) config('horizon.admin.password_hash');

        if ($user === '' || $hash === '') {
            return false;
        }

        return hash_equals($user, (string) $request->getUser())
            && password_verify((string) $request->getPassword(), $hash);
    }
}
