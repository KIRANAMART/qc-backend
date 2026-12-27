<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Attributes;

use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Domain\Enums\AttributeOwner;
use App\Modules\Catalog\Domain\Enums\AttributeType;
use App\Modules\Catalog\Domain\Models\Attribute;

final class UpdateAttributeRequest extends AttributeRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Optional and only the saved ones.
            'type' => ['sometimes', 'string', $this->unchanged($this->saved()?->type->value, 'The kind of answer can\'t change after the attribute was created.')],
            'belongs_to' => ['sometimes', 'string', $this->unchanged($this->saved()?->belongs_to->value, 'This can\'t change after the attribute was created.')],
            // The version you loaded; 409 ATTRIBUTE_VERSION_CONFLICT when someone changed the attribute since.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }

    /** Before the fields are checked: nothing about a built in attribute can be changed. */
    protected function prepareForValidation(): void
    {
        if ($this->saved()?->built_in === true) {
            throw CatalogException::attributeBuiltIn($this->saved()->name);
        }

        parent::prepareForValidation();
    }

    protected function type(): ?AttributeType
    {
        return $this->saved()?->type;
    }

    protected function belongsTo(): AttributeOwner
    {
        return $this->saved()->belongs_to ?? AttributeOwner::Product;
    }

    /** Null only while the OpenAPI file is generated: there is no route record then. */
    private function saved(): ?Attribute
    {
        $attribute = $this->route('attribute');

        return $attribute instanceof Attribute ? $attribute : null;
    }
}
