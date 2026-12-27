<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use App\Modules\Pricing\Domain\Enums\SettingAction;
use App\Modules\Pricing\Domain\Enums\SettingSubject;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One line of the history of fees, commission and cash on delivery. The database refuses to change or delete it.
 *
 * @property string $id
 * @property SettingSubject $subject
 * @property SettingAction $action
 * @property 'all'|'city'|'store'|'vendor' $scope_type
 * @property string|null $scope_id
 * @property string|null $city_id the city, or the city of the store
 * @property array<string, mixed>|null $before what counted there until then, own or not; null = the first default
 * @property array<string, mixed> $after what counts there from now on
 * @property string|null $actor_id
 * @property string|null $actor_name null = the system
 * @property string|null $note
 * @property Carbon $changed_at
 */
final class SettingChange extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'pricing.setting_history';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['subject' => SettingSubject::class, 'action' => SettingAction::class, 'before' => 'array', 'after' => 'array', 'changed_at' => 'datetime'];
    }
}
