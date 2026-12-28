<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use App\Modules\Identity\Contracts\BelongsToCityOrStore;
use App\Modules\Inventory\Domain\Enums\CountScope;
use App\Modules\Inventory\Domain\Enums\CountStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Staff count what is on the shelf, somebody else approves the differences.
 *
 * @property string $id
 * @property int $number
 * @property string $store_id
 * @property string $city_id
 * @property CountScope $scope
 * @property list<string> $category_ids
 * @property string $title
 * @property CountStatus $status
 * @property string|null $again_of_id
 * @property string $created_by_id
 * @property string $created_by_name
 * @property Carbon|null $last_counted_at
 * @property Carbon|null $submitted_at
 * @property string|null $decided_by_id
 * @property string|null $decided_by_name
 * @property Carbon|null $decided_at
 * @property string|null $decision_note
 * @property Carbon $created_at
 */
final class StockCount extends Model implements BelongsToCityOrStore
{
    use HasUlids;

    /** For the ledger. */
    public const REF = 'count';

    protected $table = 'inventory.stock_counts';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'scope' => CountScope::class,
            'category_ids' => 'array',
            'status' => CountStatus::class,
            'last_counted_at' => 'datetime',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function displayNumber(): string
    {
        return sprintf('SC-%06d', $this->number);
    }

    /** @return HasMany<StockCountLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(StockCountLine::class, 'count_id');
    }

    public function staffScopeCityId(): string
    {
        return $this->city_id;
    }

    public function staffScopeStoreId(): string
    {
        return $this->store_id;
    }
}
