<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Imports;

use App\Http\Api\ProblemException;
use App\Modules\Catalog\Application\Imports\ReadsProductForm;
use App\Modules\Catalog\Application\Products\ProductData;
use App\Modules\Catalog\Http\Requests\Admin\Products\CreateProductRequest;
use Illuminate\Contracts\Container\Container;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\ValidationException;

/** Runs the Form Request of the endpoint itself, also its check that the staff member covers all cities. */
final class ProductFormReader implements ReadsProductForm
{
    public function __construct(private readonly Container $container) {}

    public function read(array $form): ProductData
    {
        $request = CreateProductRequest::create('/', 'POST', $form);
        $request->setContainer($this->container)->setRedirector($this->container->make(Redirector::class));

        try {
            $request->validateResolved();
        } catch (ValidationException $e) {
            $errors = [];
            foreach ($e->errors() as $field => $messages) {
                $errors[] = ['field' => (string) $field, 'message' => (string) $messages[0]];
            }

            throw new ProblemException(400, 'VALIDATION_FAILED', 'The request has invalid fields.', extensions: ['errors' => $errors]);
        }

        return $request->productData();
    }
}
