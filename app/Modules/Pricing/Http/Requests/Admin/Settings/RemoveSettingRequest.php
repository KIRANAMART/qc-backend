<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Settings;

final class RemoveSettingRequest extends SettingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->changeRules(1);
    }
}
