<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Admin\Timings;

final class AddClosureRequest extends ClosureRequest
{
    protected function savedStart(): ?string
    {
        return null;
    }
}
