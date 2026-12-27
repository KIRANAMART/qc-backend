<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Attributes;

use App\Modules\Catalog\Domain\Enums\AttributeOwner;
use App\Modules\Catalog\Domain\Enums\AttributeType;
use Illuminate\Validation\Rule;

final class CreateAttributeRequest extends AttributeRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Both never change after create, because products already use them.
            'type' => ['required', Rule::in(array_column(AttributeType::forOwn(), 'value'))],
            'belongs_to' => ['required', Rule::enum(AttributeOwner::class)],
        ];
    }

    protected function type(): ?AttributeType
    {
        return AttributeType::tryFrom((string) $this->input('type'));
    }

    protected function belongsTo(): AttributeOwner
    {
        return AttributeOwner::from((string) $this->validated('belongs_to'));
    }
}
