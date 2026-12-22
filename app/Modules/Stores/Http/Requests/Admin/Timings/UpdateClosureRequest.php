<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Admin\Timings;

use App\Modules\Stores\Domain\Models\StoreClosure;

final class UpdateClosureRequest extends ClosureRequest
{
    protected function savedStart(): ?string
    {
        $closure = $this->route('closure');

        return $closure instanceof StoreClosure ? $closure->starts_on->toDateString() : null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // The version you loaded; 409 CLOSURE_VERSION_CONFLICT when someone changed the closure since.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
