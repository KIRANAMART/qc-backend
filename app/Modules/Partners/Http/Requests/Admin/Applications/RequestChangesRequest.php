<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Admin\Applications;

use App\Modules\Partners\Domain\Enums\ChangeItem;
use App\Modules\Partners\Domain\Enums\ChangeReason;
use App\Modules\Partners\Domain\RequestedChange;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class RequestChangesRequest extends DecisionRequest
{
    protected function prepareForValidation(): void
    {
        $changes = $this->input('changes');
        if (! is_array($changes)) {
            return;
        }

        foreach ($changes as $index => $change) {
            if (is_array($change) && is_string($change['message'] ?? null)) {
                $message = Str::squish($change['message']);
                $changes[$index]['message'] = $message === '' ? null : $message;
            }
        }
        $this->merge(['changes' => $changes]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->submitCountRule(),
            'changes' => ['required', 'list', 'min:1', 'max:'.count(ChangeItem::cases())],
            // A file with the numbers typed next to it, or another typed detail. Each item once.
            'changes.*.item' => ['required', 'distinct', Rule::enum(ChangeItem::class)],
            'changes.*.reason' => ['required', Rule::enum(ChangeReason::class)],
            // The vendor sees it word for word. Required when the reason is other.
            'changes.*.message' => ['nullable', 'required_if:changes.*.reason,other', 'string', 'max:300'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'changes.*.item.distinct' => 'Each item can be in the list once.',
            'changes.*.item.*' => 'Pick what the vendor must change.',
            'changes.*.reason.*' => 'Pick a reason.',
            'changes.*.message.required_if' => 'Write a message when the reason is Other.',
            'changes.*.message.*' => 'Use up to 300 letters.',
            'changes.*' => 'Pick at least one thing the vendor must change.',
        ];
    }

    /** @return non-empty-list<RequestedChange> */
    public function changes(): array
    {
        /** @var non-empty-list<array{item: string, reason: string, message?: string|null}> $changes */
        $changes = $this->validated('changes');

        return array_map(RequestedChange::fromArray(...), $changes);
    }
}
