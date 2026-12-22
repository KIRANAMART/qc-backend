<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property array{account_number: string|null} $resource
 */
final class BankAccountResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['account_number' => $this->resource['account_number']];
    }
}
