<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Http\Api\ProblemException;
use App\Modules\Identity\Application\Access\InStaffScope;
use App\Modules\Identity\Application\Access\ResolvesStaffAccess;
use App\Modules\Identity\Domain\Models\StaffUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware "staff.permission:<code>" (after auth:staff), on every admin endpoint:
 *   1. 403 FORBIDDEN unless the signed-in staff member has the permission, e.g. access.users.view
 *      (<module>.<entry>.<action>, PermissionCatalog).
 *   2. 404 NOT_FOUND when a bound record (route parameter implementing InStaffScope) is outside the
 *      staff member's scope, e.g. a city head opening another city's staff user. 404, not 403, so
 *      out-of-scope records can't be discovered. Lists filter by scope in their query.
 */
final class RequireStaffPermission
{
    public const ALIAS = 'staff.permission';

    public function __construct(private readonly ResolvesStaffAccess $access) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user('staff');
        $access = $user instanceof StaffUser ? $this->access->for($user) : null;

        if ($access === null || ! $access->can($permission)) {
            throw new ProblemException(403, 'FORBIDDEN', 'You do not have permission to do this.');
        }

        $route = $request->route();
        foreach ($route instanceof Route ? $route->parameters() : [] as $parameter) {
            if ($parameter instanceof InStaffScope && ! $access->scope()->covers($parameter->accessScope())) {
                throw new ProblemException(404, 'NOT_FOUND', 'The resource was not found.');
            }
        }

        return $next($request);
    }
}
