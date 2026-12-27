<?php

declare(strict_types=1);

use App\Modules\Pricing\Http\Controllers\Admin\Files\CheckPriceFileController;
use App\Modules\Pricing\Http\Controllers\Admin\Files\ListPriceFileRowsController;
use App\Modules\Pricing\Http\Controllers\Admin\Files\ListPriceFilesController;
use App\Modules\Pricing\Http\Controllers\Admin\Files\OpenPriceErrorsController;
use App\Modules\Pricing\Http\Controllers\Admin\Files\OpenPriceFileController;
use App\Modules\Pricing\Http\Controllers\Admin\Files\ShowPriceFileController;
use App\Modules\Pricing\Http\Controllers\Admin\Files\StartPriceFileController;
use App\Modules\Pricing\Http\Controllers\Admin\Files\StartPriceUploadController;
use App\Modules\Pricing\Http\Controllers\Admin\Files\StopPriceFileController;
use App\Modules\Pricing\Http\Controllers\Admin\Limits\CreateLimitController;
use App\Modules\Pricing\Http\Controllers\Admin\Limits\DeleteLimitController;
use App\Modules\Pricing\Http\Controllers\Admin\Limits\ListLimitsController;
use App\Modules\Pricing\Http\Controllers\Admin\Limits\UpdateLimitController;
use App\Modules\Pricing\Http\Controllers\Admin\ListHistoryController;
use App\Modules\Pricing\Http\Controllers\Admin\MrpRequests\ApproveMrpRequestController;
use App\Modules\Pricing\Http\Controllers\Admin\MrpRequests\ListMrpRequestsController;
use App\Modules\Pricing\Http\Controllers\Admin\MrpRequests\RejectMrpRequestController;
use App\Modules\Pricing\Http\Controllers\Admin\MrpRequests\ShowMrpRequestController;
use App\Modules\Pricing\Http\Controllers\Admin\Prices\BackToRuleController;
use App\Modules\Pricing\Http\Controllers\Admin\Prices\CopyPricesController;
use App\Modules\Pricing\Http\Controllers\Admin\Prices\DownloadPricesController;
use App\Modules\Pricing\Http\Controllers\Admin\Prices\ListPricesController;
use App\Modules\Pricing\Http\Controllers\Admin\Prices\SellNewPacksOnlyController;
use App\Modules\Pricing\Http\Controllers\Admin\Prices\SetPriceController;
use App\Modules\Pricing\Http\Controllers\Admin\Prices\ShowDownloadSizeController;
use App\Modules\Pricing\Http\Controllers\Admin\Prices\ShowPriceController;
use App\Modules\Pricing\Http\Controllers\Admin\Rules\CreateRuleController;
use App\Modules\Pricing\Http\Controllers\Admin\Rules\DeleteRuleController;
use App\Modules\Pricing\Http\Controllers\Admin\Rules\ListRulesController;
use App\Modules\Pricing\Http\Controllers\Admin\Rules\PreviewRuleController;
use App\Modules\Pricing\Http\Controllers\Admin\Rules\PreviewRuleRemovalController;
use App\Modules\Pricing\Http\Controllers\Admin\Rules\ShowRuleController;
use App\Modules\Pricing\Http\Controllers\Admin\Rules\UpdateRuleController;
use Illuminate\Support\Facades\Route;

// Prices of our own stores (KAN-470)  ->  /admin/v1/pricing/...   Rules: docs/pricing.md
Route::prefix('pricing/prices')->name('pricing.prices.')->middleware('auth:staff')->group(function (): void {
    $look = 'staff.permission:pricing.price-list.view';
    $change = 'staff.permission:pricing.price-list.edit';
    Route::get('/', ListPricesController::class)->middleware($look)->name('index');
    Route::get('download', DownloadPricesController::class)->middleware($look)->name('download');
    Route::get('download-size', ShowDownloadSizeController::class)->middleware($look)->name('download-size');
    Route::post('back-to-rule', BackToRuleController::class)->middleware($change)->name('back-to-rule');
    Route::post('copy', CopyPricesController::class)->middleware($change)->name('copy');
    Route::get('{pack_size}', ShowPriceController::class)->middleware($look)->name('show');
    Route::put('{pack_size}', SetPriceController::class)->middleware($change)->name('update');
    Route::post('{pack_size}/new-packs-only', SellNewPacksOnlyController::class)->middleware($change)->name('new-packs-only');
});

// Many prices with a CSV file (KAN-472).
Route::prefix('pricing/price-files')->name('pricing.price-files.')->middleware(['auth:staff', 'staff.permission:pricing.price-list.edit'])->group(function (): void {
    Route::get('/', ListPriceFilesController::class)->name('index');
    Route::post('/', StartPriceUploadController::class)->name('store');
    Route::get('{price_file}', ShowPriceFileController::class)->name('show');
    Route::get('{price_file}/rows', ListPriceFileRowsController::class)->name('rows');
    Route::get('{price_file}/file', OpenPriceFileController::class)->name('file');
    Route::get('{price_file}/error-file', OpenPriceErrorsController::class)->name('error-file');
    Route::post('{price_file}/check', CheckPriceFileController::class)->name('check');
    Route::post('{price_file}/start', StartPriceFileController::class)->name('start');
    Route::post('{price_file}/stop', StopPriceFileController::class)->name('stop');
});

// Rules that set prices, and how far vendors may go below the MRP.
Route::prefix('pricing')->name('pricing.')->middleware('auth:staff')->group(function (): void {
    $can = fn (string $action): string => "staff.permission:pricing.rules.{$action}";
    Route::get('rules', ListRulesController::class)->middleware($can('view'))->name('rules.index');
    Route::post('rules', CreateRuleController::class)->middleware($can('create'))->name('rules.store');
    Route::post('rules/preview', PreviewRuleController::class)->middleware($can('view'))->name('rules.preview');
    Route::get('rules/{price_rule}', ShowRuleController::class)->middleware($can('view'))->name('rules.show');
    Route::patch('rules/{price_rule}', UpdateRuleController::class)->middleware($can('edit'))->name('rules.update');
    Route::delete('rules/{price_rule}', DeleteRuleController::class)->middleware($can('delete'))->name('rules.destroy');
    Route::get('rules/{price_rule}/removal', PreviewRuleRemovalController::class)->middleware($can('view'))->name('rules.removal');

    Route::get('vendor-limits', ListLimitsController::class)->middleware($can('view'))->name('vendor-limits.index');
    Route::post('vendor-limits', CreateLimitController::class)->middleware($can('create'))->name('vendor-limits.store');
    Route::patch('vendor-limits/{price_limit}', UpdateLimitController::class)->middleware($can('edit'))->name('vendor-limits.update');
    Route::delete('vendor-limits/{price_limit}', DeleteLimitController::class)->middleware($can('delete'))->name('vendor-limits.destroy');

    Route::get('history', ListHistoryController::class)->middleware('staff.permission:pricing.history.view')->name('history.index');
});

// A new MRP is a change of the product, so it needs the permission for products.
Route::prefix('pricing/mrp-requests')->name('pricing.mrp-requests.')->middleware(['auth:staff', 'staff.permission:catalog.products.edit'])->group(function (): void {
    Route::get('/', ListMrpRequestsController::class)->name('index');
    Route::get('{mrp_request}', ShowMrpRequestController::class)->name('show');
    Route::post('{mrp_request}/approve', ApproveMrpRequestController::class)->name('approve');
    Route::post('{mrp_request}/reject', RejectMrpRequestController::class)->name('reject');
});
