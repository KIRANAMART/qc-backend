<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Admin\Applications;

use Illuminate\Foundation\Http\FormRequest;

/** What approve, reject and request changes share. */
abstract class DecisionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    protected function submitCountRule(): array
    {
        return [
            // The submit_count you loaded. If the vendor sent it again since, the answer is 409.
            'submit_count' => ['required', 'integer', 'min:1'],
        ];
    }

    public function submitCount(): int
    {
        return (int) $this->validated('submit_count');
    }
}
