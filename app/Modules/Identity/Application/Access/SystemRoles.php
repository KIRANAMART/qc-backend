<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Access;

use App\Modules\Identity\Domain\Enums\ScopeLevel;
use Illuminate\Support\Str;

/**
 * The 6 protected system roles (IAM-W3): read-only in the admin web, can only be duplicated.
 * Patterns use * (Str::is); a leading ! removes codes. Re-applied by identity:sync-access, so a new
 * permission reaches super admin automatically.
 */
final class SystemRoles
{
    public const SUPER_ADMIN = 'super_admin';

    public const CITY_HEAD = 'city_head';

    private const ROLE_WRITES = ['!access.roles.create', '!access.roles.edit', '!access.roles.delete',
        '!access.permissions.create', '!access.permissions.edit', '!access.permissions.delete'];

    /**
     * @return array<string, array{name: string, description: string, scope: ScopeLevel, patterns: list<string>}>
     */
    public static function definitions(): array
    {
        return [
            self::SUPER_ADMIN => [
                'name' => 'Super admin',
                'description' => 'Everything, including roles and the permission matrix.',
                'scope' => ScopeLevel::Platform,
                'patterns' => ['*'],
            ],
            'admin' => [
                'name' => 'Admin',
                'description' => 'Everything except changing roles and permissions.',
                'scope' => ScopeLevel::Platform,
                'patterns' => ['*', ...self::ROLE_WRITES],
            ],
            self::CITY_HEAD => [
                'name' => 'City head',
                'description' => 'Runs their city: orders, stores, stock, prices, vendors and city staff.',
                'scope' => ScopeLevel::City,
                'patterns' => ['dashboard.*', 'orders.*', 'customers.*', 'inventory.*', 'stores.*', 'pricing.*',
                    'partners.onboarding.view', 'partners.vendors.*', 'partners.vendor-locations.*', 'partners.vendor-listings.*', 'support.*',
                    'reports.*', 'access.users.*', 'access.scope.*', 'access.roles.view', 'access.audit.view'],
            ],
            'store_manager' => [
                'name' => 'Store manager',
                'description' => 'Runs their dark stores: orders, stock, timings and store staff.',
                'scope' => ScopeLevel::Stores,
                'patterns' => ['dashboard.overview.view', 'dashboard.live-orders.view', 'dashboard.store-health.view',
                    'orders.list.*', 'orders.detail.*', 'orders.status-update.*', 'orders.missing-items.*',
                    'orders.returns.*', 'inventory.*', 'stores.list.view', 'stores.timings.*', 'stores.staff.*', 'reports.orders.*',
                    'reports.inventory.*', '!inventory.suppliers.create', '!inventory.suppliers.edit', '!inventory.suppliers.delete', '!*.approve'],
            ],
            'support' => [
                'name' => 'Support',
                'description' => 'Customer tickets, with read access to orders and customers.',
                'scope' => ScopeLevel::Platform,
                'patterns' => ['dashboard.overview.view', 'support.*', 'orders.list.view', 'orders.detail.view',
                    'customers.list.view', 'customers.profile.view', 'customers.wallet.view'],
            ],
            'finance' => [
                'name' => 'Finance',
                'description' => 'Payments, refunds, COD, settlements and finance reports.',
                'scope' => ScopeLevel::Platform,
                'patterns' => ['dashboard.overview.view', 'finance.*', 'orders.list.view', 'orders.detail.view',
                    'orders.refund.*', 'customers.wallet.*', 'reports.sales.*', 'reports.payments.*',
                    'reports.vendors.*', 'reports.exports.*'],
            ],
        ];
    }

    /**
     * @param  list<string>  $patterns
     * @return list<string>
     */
    public static function expand(array $patterns): array
    {
        $include = array_values(array_filter($patterns, fn (string $p): bool => ! str_starts_with($p, '!')));
        $exclude = array_values(array_map(fn (string $p): string => substr($p, 1),
            array_filter($patterns, fn (string $p): bool => str_starts_with($p, '!'))));

        return array_values(array_filter(
            PermissionCatalog::codes(),
            fn (string $code): bool => Str::is($include, $code) && ! Str::is($exclude, $code),
        ));
    }
}
