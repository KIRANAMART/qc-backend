<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Admin\Applications;

final class ApproveApplicationRequest extends DecisionRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->submitCountRule();
    }
}
