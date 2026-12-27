<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Settings;

use App\Modules\Pricing\Http\Requests\PricingRequest;

/** What every change of a setting sends along. */
abstract class SettingRequest extends PricingRequest
{
    /** @return array<string, list<string>> */
    protected function changeRules(int $lowestVersion): array
    {
        return [
            // The one you loaded. 0: the place or vendor has nothing of its own yet.
            'version' => ['required', 'integer', "min:{$lowestVersion}"],
            // For staff, in the change history.
            'note' => ['sometimes', 'nullable', 'string', 'max:200'],
        ];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }

    public function note(): ?string
    {
        return $this->text('note');
    }
}
