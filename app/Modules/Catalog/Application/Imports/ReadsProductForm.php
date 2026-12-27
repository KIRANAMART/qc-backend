<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Http\Api\ProblemException;
use App\Modules\Catalog\Application\Products\ProductData;

/** The checks of the product form, for data that does not come from the browser. So a file can't do what the form can't. */
interface ReadsProductForm
{
    /**
     * @param  array<string, mixed>  $form  body of POST /admin/v1/catalog/products
     *
     * @throws ProblemException 400 with errors per field
     */
    public function read(array $form): ProductData;
}
