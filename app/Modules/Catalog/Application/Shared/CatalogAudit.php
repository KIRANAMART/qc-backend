<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shared;

use App\Modules\Identity\Contracts\RecordAudit;

/** Audit entries of the catalog. Without a city, because every city shares the catalog. */
final class CatalogAudit
{
    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function record(string $action, string $type, string $id, array $before = [], array $after = []): void
    {
        $this->audit->record('catalog', $action, $type, $id, before: $before, after: $after);
    }
}
