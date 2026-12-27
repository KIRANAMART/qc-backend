<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Attributes;

use App\Modules\Catalog\Application\Attributes\AttributeData;
use App\Modules\Catalog\Domain\Enums\AttributeOwner;
use App\Modules\Catalog\Domain\Enums\AttributeType;
use App\Modules\Catalog\Domain\Enums\AttributeUse;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Shared rules of create and update (one panel in the admin web, CAT-W1). */
abstract class AttributeRequest extends CatalogChangeRequest
{
    private const MIN_VALUES = 2;

    abstract protected function type(): ?AttributeType;

    abstract protected function belongsTo(): AttributeOwner;

    protected function prepareForValidation(): void
    {
        $this->squish('name');

        if (is_array($this->input('values'))) {
            $this->merge(['values' => array_map(
                fn (mixed $value): mixed => is_array($value) && is_string($value['label'] ?? null)
                    ? [...$value, 'label' => str($value['label'])->squish()->value()]
                    : $value,
                $this->input('values'),
            )]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Unique, ignoring case.
            'name' => ['bail', 'required', 'string', 'min:2', 'max:40', 'regex:'.self::NAME],
            'used_in' => ['required', Rule::in(array_column(AttributeUse::forOwn(), 'value'))],
            // Main categories, only with used_in main_categories; else an empty list.
            'category_ids' => ['present', 'array', 'list', 'max:100'],
            'category_ids.*' => ['required', 'ulid', 'distinct:ignore_case'],
            // Every product (or pack size) of these categories needs an answer.
            'required' => ['required', 'boolean'],
            'status' => ['required', Rule::enum(CatalogStatus::class)],
            // In shop order. 2 to 100 for a choice, else an empty list.
            'values' => ['present', 'array', 'list', 'max:100'],
            // Id of a saved value; leave it out for a new one. A saved value you don't send is removed.
            'values.*.id' => ['sometimes', 'nullable', 'ulid', 'distinct:ignore_case'],
            'values.*.label' => ['required', 'string', 'max:40'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.*' => 'Enter 2 to 40 letters.',
            'type.*' => 'Pick the kind of answer.',
            'belongs_to.*' => 'Pick the product or each pack size.',
            'used_in.*' => 'Pick all categories or some main categories.',
            'category_ids.*' => 'Pick at least one category.',
            'required.*' => 'Say if it must be filled.',
            'status.*' => 'Pick Active or Hidden.',
            'values.max' => 'Use up to 100 values.',
            'values.*.label.*' => 'Enter 1 to 40 letters.',
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isEmpty()) {
                $this->checkCategories($validator);
                $this->checkValues($validator);
            }
        }];
    }

    public function attributeData(): AttributeData
    {
        /** @var list<array{id?: string|null, label: string}> $values */
        $values = $this->validated('values') ?? [];

        return new AttributeData(
            name: (string) $this->validated('name'),
            type: $this->type() ?? AttributeType::Text,
            belongsTo: $this->belongsTo(),
            usedIn: AttributeUse::from((string) $this->validated('used_in')),
            categoryIds: array_values(array_map(strtolower(...), (array) $this->validated('category_ids'))),
            required: $this->boolean('required'),
            status: CatalogStatus::from((string) $this->validated('status')),
            values: array_map(fn (array $value): array => [
                'id' => isset($value['id']) ? strtolower($value['id']) : null,
                'label' => $value['label'],
            ], $values),
        );
    }

    private function checkCategories(Validator $validator): void
    {
        $some = $this->input('used_in') === AttributeUse::MainCategories->value;

        if ($some && $this->input('category_ids') === []) {
            $validator->errors()->add('category_ids', 'Pick at least one category.');
        }
        if (! $some && $this->input('category_ids') !== []) {
            $validator->errors()->add('category_ids', 'Leave this empty when it is used in all categories.');
        }
    }

    private function checkValues(Validator $validator): void
    {
        /** @var list<array{label: string}> $values */
        $values = $this->input('values');

        if ($this->type() !== AttributeType::Choice) {
            if ($values !== []) {
                $validator->errors()->add('values', 'Only a choice has values.');
            }

            return;
        }

        if (count($values) < self::MIN_VALUES) {
            $validator->errors()->add('values', 'Enter 2 to 100 values.');
        }

        $seen = [];
        foreach ($values as $index => $value) {
            $key = mb_strtolower($value['label']);
            if (isset($seen[$key])) {
                $validator->errors()->add("values.{$index}.label", "{$value['label']} is there twice.");
            }
            $seen[$key] = true;
        }
    }
}
