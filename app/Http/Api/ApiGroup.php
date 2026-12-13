<?php

declare(strict_types=1);

namespace App\Http\Api;

use Illuminate\Http\Request;

/**
 * One API group per app (doc 04 / doc 07). Each group has its own URL prefix,
 * route name prefix, middleware group and rate limiter, all named "{app}.v1".
 *
 * Add a case here (and a routes/api/{app}_v1.php file) to open a new app group,
 * e.g. Rider or Store in Release 2.
 */
enum ApiGroup: string
{
    case Admin = 'admin';
    case Customer = 'customer';
    case Vendor = 'vendor';

    /** URL prefix, e.g. "admin/v1". */
    public function prefix(): string
    {
        return "{$this->value}/v1";
    }

    /** Middleware group and rate limiter name, e.g. "admin.v1". */
    public function key(): string
    {
        return "{$this->value}.v1";
    }

    /** Scramble API name and OpenAPI file name, e.g. "admin-v1" (openapi/admin-v1.json, /docs/admin-v1). */
    public function docsName(): string
    {
        return "{$this->value}-v1";
    }

    /** Route name prefix, e.g. "admin.v1." (route: admin.v1.orders.cancel). */
    public function routeName(): string
    {
        return "{$this->key()}.";
    }

    /** File with the group's shared routes (health), e.g. routes/api/admin_v1.php. */
    public function sharedRouteFile(): string
    {
        return "routes/api/{$this->value}_v1.php";
    }

    /** Route file a module adds for this group: app/Modules/<M>/Http/routes/admin_v1.php. */
    public function moduleRouteFileName(): string
    {
        return "{$this->value}_v1.php";
    }

    /** True for /{app}/... API routes and the /health and /ready probes. */
    public static function isApiRequest(Request $request): bool
    {
        $patterns = array_map(fn (self $group): string => "{$group->value}/*", self::cases());

        return $request->is(...[...$patterns, 'health', 'ready']);
    }
}
