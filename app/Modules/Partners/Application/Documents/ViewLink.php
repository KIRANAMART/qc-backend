<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Documents;

use Illuminate\Support\Carbon;

final readonly class ViewLink
{
    public function __construct(
        public string $url,
        public Carbon $expiresAt,
    ) {}
}
