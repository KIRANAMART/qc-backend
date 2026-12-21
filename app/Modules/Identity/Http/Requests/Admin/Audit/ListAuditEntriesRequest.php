<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Admin\Audit;

use App\Modules\Identity\Application\Audit\AuditFilters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

final class ListAuditEntriesRequest extends FormRequest
{
    public const DEFAULT_DAYS = 7;

    public const MAX_DAYS = 90;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Start of the window (ISO 8601 date or time). Default: 7 days before `to`.
            'from' => ['sometimes', 'nullable', 'date'],
            // End of the window (ISO 8601). Default: now. At most 90 days after `from`.
            'to' => ['sometimes', 'nullable', 'date'],
            // Staff user who did it; `system` = jobs and webhooks.
            'actor_id' => ['sometimes', 'nullable', 'string', 'max:26'],
            // identity, catalog, orders...
            'module' => ['sometimes', 'nullable', 'string', 'max:30'],
            // Exact action (staff_user.updated) or a prefix ending in .* (auth.*).
            'action' => ['sometimes', 'nullable', 'string', 'max:60'],
            // What was changed, e.g. staff_user, role.
            'subject_type' => ['sometimes', 'nullable', 'string', 'max:60'],
            'subject_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'city_id' => ['sometimes', 'nullable', 'string', 'max:26'],
            'store_id' => ['sometimes', 'nullable', 'string', 'max:26'],
            'cursor' => ['sometimes', 'nullable', 'string'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            [$from, $to] = $this->window();
            if ($from->greaterThan($to)) {
                $validator->errors()->add('from', 'The start must be before the end.');
            } elseif ($from->diffInDays($to, true) > self::MAX_DAYS) {
                $validator->errors()->add('from', 'Choose at most '.self::MAX_DAYS.' days at a time.');
            }
        }];
    }

    public function filters(): AuditFilters
    {
        [$from, $to] = $this->window();
        $actor = $this->text('actor_id');

        return new AuditFilters(
            from: $from,
            to: $to,
            actorId: $actor === 'system' ? null : $actor,
            system: $actor === 'system',
            module: $this->text('module'),
            action: $this->text('action'),
            subjectType: $this->text('subject_type'),
            subjectId: $this->text('subject_id'),
            cityId: $this->text('city_id'),
            storeId: $this->text('store_id'),
        );
    }

    /** @return array{Carbon, Carbon} */
    private function window(): array
    {
        $to = $this->filled('to') ? Carbon::parse($this->string('to')->toString()) : now();
        $from = $this->filled('from') ? Carbon::parse($this->string('from')->toString()) : $to->copy()->subDays(self::DEFAULT_DAYS);

        return [$from, $to];
    }

    private function text(string $key): ?string
    {
        return $this->filled($key) ? $this->string($key)->toString() : null;
    }
}
