<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/**
 * Public contract of the shared audit log (KAN-161). Any module records its admin writes here,
 * inside the same DB transaction as the change, so the entry and the change commit together.
 *
 *   $audit->record('catalog', 'product.updated', 'product', $product->id,
 *       before: ['price' => 1000], after: ['price' => 900], cityId: $product->city_id);
 *
 * - Only changed fields are kept ({"field": {"from": ..., "to": ...}}).
 * - Secrets (password, token, otp, secret, api key, pin, card...) are never stored: the value becomes "[redacted]".
 * - Actor = the signed-in staff member, or "System" (null) for jobs and webhooks; pass $actorId to override.
 * - IP, user agent and request id are taken from the current request.
 * - city/store ids decide who may read the entry: none = platform staff only.
 */
interface RecordAudit
{
    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return string the audit entry id
     */
    public function record(
        string $module,
        string $action,
        string $entityType,
        string $entityId,
        array $before = [],
        array $after = [],
        ?string $reason = null,
        ?string $actorId = null,
        ?string $cityId = null,
        ?string $storeId = null,
    ): string;
}
