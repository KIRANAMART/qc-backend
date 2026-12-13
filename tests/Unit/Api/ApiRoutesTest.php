<?php

declare(strict_types=1);

use App\Http\Api\ApiGroup;
use App\Http\Api\ApiRoutes;

it('finds each module route file for its own API group only', function (): void {
    $base = sys_get_temp_dir().'/kan72-modules-'.bin2hex(random_bytes(4));

    foreach (['Orders/Http/routes/admin_v1.php', 'Orders/Http/routes/customer_v1.php', 'Catalog/Http/routes/admin_v1.php', 'Stores/Http/.gitkeep'] as $file) {
        $dir = dirname("{$base}/{$file}");

        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        file_put_contents("{$base}/{$file}", '<?php');
    }

    expect(ApiRoutes::moduleRouteFiles(ApiGroup::Admin, $base))->toBe([
        "{$base}/Catalog/Http/routes/admin_v1.php",
        "{$base}/Orders/Http/routes/admin_v1.php",
    ])
        ->and(ApiRoutes::moduleRouteFiles(ApiGroup::Customer, $base))->toBe(["{$base}/Orders/Http/routes/customer_v1.php"])
        ->and(ApiRoutes::moduleRouteFiles(ApiGroup::Vendor, $base))->toBe([]);
});

it('names prefixes, middleware groups and route names the same way', function (): void {
    expect(ApiGroup::Admin->prefix())->toBe('admin/v1')
        ->and(ApiGroup::Admin->key())->toBe('admin.v1')
        ->and(ApiGroup::Admin->routeName())->toBe('admin.v1.')
        ->and(ApiGroup::Customer->moduleRouteFileName())->toBe('customer_v1.php');
});
