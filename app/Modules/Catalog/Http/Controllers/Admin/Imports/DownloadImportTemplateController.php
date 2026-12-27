<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Imports;

use App\Modules\Catalog\Application\Imports\ImportTemplate;
use Illuminate\Http\Response;

/**
 * @tags Import and export
 */
final class DownloadImportTemplateController
{
    /**
     * Download the template.
     *
     * A CSV file with every column of today, also your own attributes (attr_...), and example lines that an import skips. Needs
     * permission catalog.import.view.
     */
    public function __invoke(ImportTemplate $template): Response
    {
        return new Response($template(), 200, ['Content-Type' => 'text/csv; charset=utf-8', 'Content-Disposition' => 'attachment; filename="products-template.csv"', 'Cache-Control' => 'no-store']);
    }
}
