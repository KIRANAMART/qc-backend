<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Http\Api\ProblemException;
use App\Modules\Identity\Application\VendorAuth\BelongsToVendor;
use App\Modules\Identity\Domain\Models\VendorUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware "vendor.permission:<code>" (after auth:vendor), on every vendor endpoint:
 *   1. 403 FORBIDDEN unless the user's vendor role has the permission, e.g. staff.manage (VendorRole).
 *   2. 404 NOT_FOUND when a bound record (route parameter implementing BelongsToVendor) belongs to another
 *      vendor. 404, not 403, so other vendors' records can't be discovered (IDOR protection).
 */
final class RequireVendorPermission
{
    public const ALIAS = 'vendor.permission';

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user('vendor');

        if (! $user instanceof VendorUser || ! $user->role->can($permission)) {
            throw new ProblemException(403, 'FORBIDDEN', 'You do not have permission to do this.');
        }

        $route = $request->route();
        foreach ($route instanceof Route ? $route->parameters() : [] as $parameter) {
            if ($parameter instanceof BelongsToVendor && $parameter->vendorId() !== $user->vendor_id) {
                throw new ProblemException(404, 'NOT_FOUND', 'The resource was not found.');
            }
        }

        return $next($request);
    }
}
