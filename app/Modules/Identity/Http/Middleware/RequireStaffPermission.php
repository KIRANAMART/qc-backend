<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Http\Api\ProblemException;
use App\Modules\Identity\Application\Access\ResolvesStaffAccess;
use App\Modules\Identity\Domain\Models\StaffUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware "staff.permission:<code>" (after auth:staff): 403 FORBIDDEN unless the signed-in
 * staff member has the permission, e.g. access.users.view. Codes = admin web registry key + action.
 */
final class RequireStaffPermission
{
    public const ALIAS = 'staff.permission';

    public function __construct(private readonly ResolvesStaffAccess $access) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user('staff');

        if (! $user instanceof StaffUser || ! in_array($permission, $this->access->for($user)->permissions, true)) {
            throw new ProblemException(403, 'FORBIDDEN', 'You do not have permission to do this.');
        }

        return $next($request);
    }
}
