<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One permission code <module>.<entry>.<action>, e.g. orders.cancel.edit. Rows are synced from
 * PermissionCatalog (the admin web module registry); never edited by hand.
 *
 * @property string $code
 * @property string $module
 * @property string $entry
 * @property string $action
 * @property int $sort
 */
final class Permission extends Model
{
    protected $table = 'identity.permissions';

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['code', 'module', 'entry', 'action', 'sort'];
}
