<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Access;

/**
 * Every permission the admin web can check, built from its module registry (qc-admin-web
 * src/config/modules.ts, doc 13): code = <module key>.<entry key>.<action>, e.g. orders.cancel.edit.
 *
 * The 14 Release 1 modules (M01-M09, M11-M15) appear in the role matrix (IAM-W3). Each module lists
 * the actions that make sense for it; every entry of the module gets those actions. Any action
 * implies view. M10 Delivery arrives with Release 2; M16 My Account is open to every staff member.
 *
 * When the registry changes: update MODULES and run `php artisan identity:sync-access`.
 */
final class PermissionCatalog
{
    public const ACTIONS = ['view', 'create', 'edit', 'delete', 'approve'];

    /** Granted to every signed-in staff member (My Account pages), not stored in roles. */
    public const ALWAYS = ['account.*'];

    /**
     * module key => [title, actions, entry key => entry title]
     *
     * @var array<string, array{title: string, actions: list<string>, entries: array<string, string>}>
     */
    public const MODULES = [
        'dashboard' => ['title' => 'Dashboard', 'actions' => ['view'], 'entries' => [
            'overview' => 'Overview', 'live-orders' => 'Live Orders Board', 'store-health' => 'Store Health',
            'city-map' => 'City Map View', 'alerts' => 'Alerts Center',
        ]],
        'orders' => ['title' => 'Orders', 'actions' => ['view', 'create', 'edit', 'delete', 'approve'], 'entries' => [
            'list' => 'All Orders', 'detail' => 'Order Detail', 'status-update' => 'Update Status',
            'cancel' => 'Cancel Order', 'refund' => 'Refund', 'missing-items' => 'Missing Item Handling',
            'vendor-orders' => 'Vendor Orders', 'returns' => 'Returns and RTO', 'delayed' => 'Delayed and SLA Breach',
            'audit' => 'Order Audit Trail', 'bulk' => 'Bulk Actions and Export',
        ]],
        'customers' => ['title' => 'Customers', 'actions' => ['view', 'edit', 'delete'], 'entries' => [
            'list' => 'All Customers', 'profile' => 'Customer 360 Profile', 'block' => 'Block and Fraud Flags',
            'wallet' => 'Refund Wallet', 'programs' => 'Loyalty, Referral, Membership',
        ]],
        'catalog' => ['title' => 'Catalog', 'actions' => ['view', 'create', 'edit', 'delete', 'approve'], 'entries' => [
            'products' => 'Products', 'categories' => 'Categories', 'brands' => 'Brands',
            'attributes' => 'Attributes and Variants', 'tax' => 'Tax and HSN', 'approvals' => 'Approval Queue',
            'brand-submissions' => 'Brand Submissions', 'import' => 'Bulk Import and Export',
            'media' => 'Media Library', 'collections' => 'Collections and Tags',
        ]],
        'inventory' => ['title' => 'Inventory', 'actions' => ['view', 'create', 'edit', 'delete', 'approve'], 'entries' => [
            'overview' => 'Stock Overview', 'inward' => 'Stock Inward (GRN)', 'batches' => 'Batches and Expiry',
            'adjustments' => 'Stock Adjustment', 'ledger' => 'Movement Ledger', 'alerts' => 'Low Stock Alerts',
            'transfers' => 'Stock Transfer', 'audits' => 'Cycle Count and Audit', 'purchase-orders' => 'Purchase Orders',
            'suppliers' => 'Suppliers',
        ]],
        'stores' => ['title' => 'Stores', 'actions' => ['view', 'create', 'edit', 'delete'], 'entries' => [
            'cities' => 'Cities', 'list' => 'Dark Stores', 'area' => 'Service Area', 'timings' => 'Store Timings',
            'capacity' => 'Promise Time and Capacity', 'staff' => 'Store Staff', 'serviceability' => 'Serviceability Checker',
        ]],
        'pricing' => ['title' => 'Pricing', 'actions' => ['view', 'create', 'edit', 'delete', 'approve'], 'entries' => [
            'price-list' => 'Store Price List', 'rules' => 'Price Rules', 'fees' => 'Fees', 'coupons' => 'Coupons',
            'offers' => 'Offers and Combos', 'history' => 'Price History',
        ]],
        'finance' => ['title' => 'Finance', 'actions' => ['view', 'create', 'edit', 'approve'], 'entries' => [
            'transactions' => 'Transactions', 'transaction-detail' => 'Transaction Detail', 'refunds' => 'Refunds Queue',
            'cod' => 'COD Collection', 'reconciliation' => 'Reconciliation', 'gateways' => 'Gateway Routing',
            'commission' => 'Commission Rules', 'settlements' => 'Vendor Settlements', 'invoices' => 'Invoices and GST',
            'franchise' => 'Franchise Revenue Share',
        ]],
        'partners' => ['title' => 'Partners', 'actions' => ['view', 'create', 'edit', 'delete', 'approve'], 'entries' => [
            'onboarding' => 'Vendor Onboarding and KYC', 'vendors' => 'Vendors', 'vendor-locations' => 'Vendor Locations',
            'vendor-listings' => 'Vendor Listings', 'vendor-performance' => 'Vendor Performance',
            'franchise' => 'Franchise Partners', 'fleet' => 'Fleet Agencies', 'brands' => 'Brand Partners and API Keys',
        ]],
        'access' => ['title' => 'Access Control', 'actions' => ['view', 'create', 'edit', 'delete'], 'entries' => [
            'users' => 'Staff Users', 'roles' => 'Roles', 'permissions' => 'Permissions Matrix',
            'scope' => 'Access Scope', 'security' => 'Login Security', 'audit' => 'Audit Log',
        ]],
        'support' => ['title' => 'Support', 'actions' => ['view', 'create', 'edit', 'delete'], 'entries' => [
            'tickets' => 'Tickets', 'ticket-detail' => 'Ticket Resolution', 'faq' => 'FAQ and Help Content',
            'chat' => 'Live Chat and Call', 'bot' => 'AI Chatbot Console',
        ]],
        'content' => ['title' => 'Content', 'actions' => ['view', 'create', 'edit', 'delete', 'approve'], 'entries' => [
            'banners' => 'Home Banners', 'home' => 'Home Layout', 'templates' => 'Notification Templates',
            'campaigns' => 'Campaigns', 'pages' => 'Static Pages',
        ]],
        'reports' => ['title' => 'Reports', 'actions' => ['view', 'create'], 'entries' => [
            'sales' => 'Sales', 'orders' => 'Orders', 'inventory' => 'Inventory', 'payments' => 'Payments',
            'vendors' => 'Vendor Sales', 'exports' => 'Export Center', 'insights' => 'BI and AI Insights',
        ]],
        'settings' => ['title' => 'System Settings', 'actions' => ['view', 'edit'], 'entries' => [
            'platform' => 'Platform Settings', 'reasons' => 'Reason Codes', 'app-versions' => 'App Versions',
            'integrations' => 'Integrations', 'flags' => 'Feature Flags',
        ]],
    ];

    /**
     * Every permission in matrix order.
     *
     * @return list<array{code: string, module: string, entry: string, action: string, sort: int}>
     */
    public static function all(): array
    {
        $rows = [];
        foreach (self::MODULES as $module => $definition) {
            foreach (array_keys($definition['entries']) as $entry) {
                foreach ($definition['actions'] as $action) {
                    $rows[] = [
                        'code' => "{$module}.{$entry}.{$action}",
                        'module' => $module,
                        'entry' => $entry,
                        'action' => $action,
                        'sort' => count($rows) + 1,
                    ];
                }
            }
        }

        return $rows;
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return array_column(self::all(), 'code');
    }

    /**
     * Adds view for every entry that has another action ("any action implies view").
     *
     * @param  list<string>  $codes
     * @return list<string>
     */
    public static function withImpliedView(array $codes): array
    {
        foreach ($codes as $code) {
            $codes[] = substr($code, 0, (int) strrpos($code, '.')).'.view';
        }

        return array_values(array_intersect(self::codes(), $codes));
    }

    /**
     * The page-level codes the admin web checks with requireAccess (<module>.<entry>): an entry is
     * open when any of its actions is granted. Returned by GET /auth/me next to the action codes.
     *
     * @param  list<string>  $codes
     * @return list<string>
     */
    public static function entryCodes(array $codes): array
    {
        $entries = array_map(fn (string $code): string => substr($code, 0, (int) strrpos($code, '.')), $codes);

        return array_values(array_unique($entries));
    }
}
