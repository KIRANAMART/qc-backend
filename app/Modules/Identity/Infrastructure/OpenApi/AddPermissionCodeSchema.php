<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\OpenApi;

use App\Modules\Identity\Application\Access\PermissionCatalog;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\StringType;

/**
 * Puts the permission seed (PermissionCatalog) into openapi/admin-v1.json as the schema PermissionCode
 * (KAN-172). It ships inside @kiranamart/api-admin, so the admin web's CI can check that every code of
 * its module registry exists here (src/config/modules.permissions.test.ts) and fail when one is missing.
 */
final class AddPermissionCodeSchema
{
    public const NAME = 'PermissionCode';

    public function __invoke(OpenApi $openApi): void
    {
        $type = (new StringType)->enum(PermissionCatalog::codes());
        $type->setDescription('A permission of the role matrix: <module>.<entry>.<action> (PermissionCatalog, KAN-160).');

        $openApi->components->addSchema(self::NAME, Schema::fromType($type));
    }
}
