<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Http\Api\ProblemException;
use App\Modules\Identity\Application\Access\AccessScope;
use App\Modules\Identity\Application\Access\InStaffScope;
use App\Modules\Identity\Application\Access\ResolvesStaffAccess;
use App\Modules\Identity\Contracts\BelongsToCityOrStore;
use App\Modules\Identity\Domain\Models\StaffUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware "staff.permission:<code>" (after auth:staff), on every admin endpoint:
 *   1. 403 FORBIDDEN unless the signed-in staff member has the permission, e.g. access.users.view
 *      (<module>.<entry>.<action>, PermissionCatalog). Several codes with | between them: one of them is enough.
 *   2. 404 NOT_FOUND when a bound record (route parameter implementing InStaffScope, or
 *      BelongsToCityOrStore in other modules) is outside the staff member's scope, e.g. a city head opening another city's staff user. 404, not 403, so
 *      out-of-scope records can't be discovered. Lists filter by scope in their query.
 */
final class RequireStaffPermission
{
    public const ALIAS = 'staff.permission';

    public function __construct(private readonly ResolvesStaffAccess $access) {}

    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = $request->user('staff');
        $access = $user instanceof StaffUser ? $this->access->for($user) : null;

        if ($access === null || ! array_any(explode('|', $permissions), $access->can(...))) {
            throw new ProblemException(403, 'FORBIDDEN', 'You do not have permission to do this.');
        }

        $route = $request->route();
        foreach ($route instanceof Route ? $route->parameters() : [] as $parameter) {
            $recordScope = match (true) {
                $parameter instanceof InStaffScope => $parameter->accessScope(),
                $parameter instanceof BelongsToCityOrStore => AccessScope::ofRecord($parameter->staffScopeCityId(), $parameter->staffScopeStoreId()),
                default => null,
            };

            if ($recordScope !== null && ! $access->scope()->covers($recordScope)) {
                throw new ProblemException(404, 'NOT_FOUND', 'The resource was not found.');
            }
        }

        return $next($request);
    }
}
