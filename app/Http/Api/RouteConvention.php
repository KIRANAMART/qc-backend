<?php

declare(strict_types=1);

namespace App\Http\Api;

use Illuminate\Routing\Route;

/**
 * The API route rules from docs/api-conventions.md as code, so a test can enforce them.
 *
 *   /{app}/v1/{module-prefix}/{resource}/{param}/{action}
 *   e.g. GET /admin/v1/catalog/products/{product}   name admin.v1.catalog.products.show
 *        POST /admin/v1/orders/{order}/cancel       name admin.v1.orders.cancel
 */
final class RouteConvention
{
    private const SEGMENT = '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/';

    private const PARAMETER = '/\A\{[a-z][a-z0-9_]*\??\}\z/';

    /**
     * @param  array<string, list<string>>  $modulePrefixes  module name => URL prefixes (config api.modules)
     * @param  list<string>  $reservedPrefixes  prefixes owned by the group itself (health)
     */
    public function __construct(
        private readonly array $modulePrefixes,
        private readonly array $reservedPrefixes,
    ) {}

    public static function fromConfig(): self
    {
        /** @var array<string, list<string>> $modules */
        $modules = config('api.modules', []);
        /** @var list<string> $reserved */
        $reserved = config('api.reserved_prefixes', []);

        return new self($modules, $reserved);
    }

    /** The API group a route belongs to, by its URL; null for non-API routes (web, docs, probes). */
    public static function groupOf(Route $route): ?ApiGroup
    {
        $first = explode('/', $route->uri())[0];

        return ApiGroup::tryFrom($first);
    }

    /** @return list<string> human-readable rule violations; empty when the route follows the convention */
    public function violations(Route $route): array
    {
        $group = self::groupOf($route);

        if ($group === null) {
            return [];
        }

        $uri = $route->uri();
        $label = implode('|', $route->methods()).' /'.$uri;
        $violations = [];

        if (! str_starts_with($uri.'/', $group->prefix().'/')) {
            return ["{$label}: must start with /{$group->prefix()}/"];
        }

        $segments = array_values(array_filter(explode('/', substr($uri, strlen($group->prefix())))));

        if ($segments === []) {
            $violations[] = "{$label}: needs a module prefix after /{$group->prefix()}";
        }

        foreach ($segments as $segment) {
            if (preg_match(self::SEGMENT, $segment) !== 1 && preg_match(self::PARAMETER, $segment) !== 1) {
                $violations[] = "{$label}: segment \"{$segment}\" must be kebab-case or a snake_case {parameter}";
            }
        }

        $name = $route->getName();

        if ($name === null || ! str_starts_with($name, $group->routeName())) {
            $violations[] = "{$label}: route name must start with \"{$group->routeName()}\"";
        }

        if (! in_array($group->key(), $route->gatherMiddleware(), true)) {
            $violations[] = "{$label}: must run in middleware group \"{$group->key()}\"";
        }

        if ($route->getActionName() === 'Closure') {
            $violations[] = "{$label}: use a controller, not a closure (closures break route caching and OpenAPI)";
        }

        $first = $segments[0] ?? '';
        $module = $this->moduleOf($route);

        if ($module !== null) {
            $allowed = $this->modulePrefixes[$module] ?? [];

            if (! in_array($first, $allowed, true)) {
                $violations[] = "{$label}: module {$module} may only use prefixes [".implode(', ', $allowed).'] (config/api.php)';
            }
        } elseif ($first !== '' && ! in_array($first, $this->reservedPrefixes, true)) {
            $violations[] = "{$label}: \"{$first}\" is not a group route; module endpoints live in app/Modules/<Module>/Http/routes";
        }

        return $violations;
    }

    /** Module that owns the route's controller, e.g. "Orders" for App\Modules\Orders\Http\...; null otherwise. */
    private function moduleOf(Route $route): ?string
    {
        if (preg_match('/\AApp\\\\Modules\\\\([A-Za-z]+)\\\\/', $route->getActionName(), $match) === 1) {
            return $match[1];
        }

        return null;
    }
}
