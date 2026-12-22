<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Timings;

use App\Modules\Stores\Application\Stores\StoreAudit;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\StoreClosure;

/** Audit entries of closures, filed under the store. */
final class ClosureAudit
{
    public function __construct(private readonly StoreAudit $audit) {}

    /** @return array<string, string> */
    public static function snapshot(StoreClosure $closure): array
    {
        return [
            'closure_name' => $closure->name,
            'closure_starts_on' => $closure->starts_on->toDateString(),
            'closure_ends_on' => $closure->ends_on->toDateString(),
        ];
    }

    /**
     * @param  array<string, string>  $before
     * @param  array<string, string>  $after
     */
    public function record(string $action, DarkStore $store, StoreClosure $closure, array $before, array $after): void
    {
        $this->audit->change($action, $store, $before, $after, "Closure: {$closure->name}");
    }
}
