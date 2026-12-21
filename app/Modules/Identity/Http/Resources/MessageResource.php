<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A short message for the user, e.g. after "forgot password".
 *
 * @property string $resource
 */
final class MessageResource extends JsonResource
{
    /** @return array{message: string} */
    public function toArray(Request $request): array
    {
        return ['message' => $this->resource];
    }
}
