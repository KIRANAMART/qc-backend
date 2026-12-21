<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Application\Audit\MaskPersonalData;
use App\Modules\Identity\Domain\Models\AuditEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One audit log entry. Email and mobile values are masked unless $showPersonalData (super admin).
 * actor = null means "System" (jobs, webhooks, sign-in attempts).
 *
 * @property AuditEntry $resource
 */
final class AuditEntryResource extends JsonResource
{
    public function __construct(AuditEntry $resource, private readonly bool $showPersonalData = false)
    {
        parent::__construct($resource);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $actor = $this->resource->actor;
        $changes = $this->resource->changes;

        return [
            'id' => $this->resource->id,
            'created_at' => $this->resource->created_at->toIso8601String(),
            /** @var array{id: string, name: string, email: string}|null */
            'actor' => $actor === null ? null : [
                'id' => $actor->id,
                'name' => $actor->name,
                'email' => $this->showPersonalData ? $actor->email : MaskPersonalData::email($actor->email),
            ],
            'module' => $this->resource->module,
            'action' => $this->resource->action,
            'subject_type' => $this->resource->subject_type,
            'subject_id' => $this->resource->subject_id,
            /**
             * Changed fields: {"field": {"from": ..., "to": ...}}. Secrets are always "[redacted]".
             *
             * @var array<string, mixed>
             */
            'changes' => (object) ($this->showPersonalData ? $changes : MaskPersonalData::inChanges($changes)),
            'reason' => $this->resource->reason,
            'city_id' => $this->resource->city_id,
            'store_id' => $this->resource->store_id,
            'ip_address' => $this->resource->ip_address,
            'user_agent' => $this->resource->user_agent,
            'request_id' => $this->resource->request_id,
        ];
    }
}
