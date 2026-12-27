<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Http\Api\ProblemException;
use App\Modules\Catalog\Domain\Models\Product;

/**
 * Collects what is wrong with a product form, so staff see everything at once. The answer looks like every other 400
 * and also names the products that already use a name, SKU or barcode, so the form can link to them.
 */
final class ProductErrors
{
    /** @var array<string, string> field => first message */
    private array $errors = [];

    /** @var list<array{field: string, product_id: string, number: string, name: string}> */
    private array $duplicates = [];

    public function add(string $field, string $message): void
    {
        $this->errors[$field] ??= $message;
    }

    public function duplicate(string $field, string $message, Product $other): void
    {
        $this->add($field, $message);
        $this->duplicates[] = ['field' => $field, 'product_id' => $other->id, 'number' => $other->displayNumber(), 'name' => $other->name];
    }

    /** @throws ProblemException */
    public function throwIfAny(): void
    {
        if ($this->errors === []) {
            return;
        }

        throw new ProblemException(400, 'VALIDATION_FAILED', 'The request has invalid fields.', extensions: array_filter([
            'errors' => array_map(fn (string $field, string $message): array => ['field' => $field, 'message' => $message], array_keys($this->errors), $this->errors),
            'duplicates' => $this->duplicates,
        ]));
    }
}
