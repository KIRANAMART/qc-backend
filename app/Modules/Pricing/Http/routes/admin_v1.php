<?php

declare(strict_types=1);

use App\Modules\Pricing\Http\Controllers\Admin\Cod\ListCodHistoryController;
use App\Modules\Pricing\Http\Controllers\Admin\Cod\ListCodSettingsController;
use App\Modules\Pricing\Http\Controllers\Admin\Cod\RemoveCityCodController;
use App\Modules\Pricing\Http\Controllers\Admin\Cod\SaveCityCodController;
use App\Modules\Pricing\Http\Controllers\Admin\Cod\SaveDefaultCodController;
use App\Modules\Pricing\Http\Controllers\Admin\Commission\ListCommissionHistoryController;
use App\Modules\Pricing\Http\Controllers\Admin\Commission\ListVendorRatesController;
use App\Modules\Pricing\Http\Controllers\Admin\Commission\RemoveVendorRateController;
use App\Modules\Pricing\Http\Controllers\Admin\Commission\SaveDefaultRateController;
use App\Modules\Pricing\Http\Controllers\Admin\Commission\SaveVendorRateController;
use App\Modules\Pricing\Http\Controllers\Admin\Commission\ShowDefaultRateController;
use App\Modules\Pricing\Http\Controllers\Admin\Commission\ShowVendorRateController;
use App\Modules\Pricing\Http\Controllers\Admin\Coupons\CreateCouponController;
use App\Modules\Pricing\Http\Controllers\Admin\Coupons\DeleteCouponController;
use App\Modules\Pricing\Http\Controllers\Admin\Coupons\ListCouponHistoryController;
use App\Modules\Pricing\Http\Controllers\Admin\Coupons\ListCouponsController;
use App\Modules\Pricing\Http\Controllers\Admin\Coupons\ListCouponUsesController;
use App\Modules\Pricing\Http\Controllers\Admin\Coupons\ShowCouponController;
use App\Modules\Pricing\Http\Controllers\Admin\Coupons\ShowCouponReportController;
use App\Modules\Pricing\Http\Controllers\Admin\Coupons\SwitchCouponOffController;
use App\Modules\Pricing\Http\Controllers\Admin\Coupons\SwitchCouponOnController;
use App\Modules\Pricing\Http\Controllers\Admin\Coupons\UpdateCouponController;
use App\Modules\Pricing\Http\Controllers\Admin\Fees\ListFeeHistoryController;
use App\Modules\Pricing\Http\Controllers\Admin\Fees\ListFeePlacesController;
use App\Modules\Pricing\Http\Controllers\Admin\Fees\RemoveOwnFeesController;
use App\Modules\Pricing\Http\Controllers\Admin\Fees\SaveChargesController;
use App\Modules\Pricing\Http\Controllers\Admin\Fees\SaveDeliveryFeesController;
use App\Modules\Pricing\Http\Controllers\Admin\Fees\ShowFeesController;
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

// Fees of customers and cash on delivery (KAN-442)  ->  Rules: docs/fees-and-commission.md
Route::prefix('pricing')->name('pricing.')->middleware('auth:staff')->group(function (): void {
    $look = 'staff.permission:pricing.fees.view';
    $change = 'staff.permission:pricing.fees.edit';
    Route::get('fees', ShowFeesController::class)->middleware($look)->name('fees.show');
    Route::get('fees/places', ListFeePlacesController::class)->middleware($look)->name('fees.places');
    Route::get('fees/history', ListFeeHistoryController::class)->middleware($look)->name('fees.history');
    Route::put('fees/delivery', SaveDeliveryFeesController::class)->middleware($change)->name('fees.delivery.update');
    Route::put('fees/charges', SaveChargesController::class)->middleware($change)->name('fees.charges.update');
    Route::post('fees/remove-own', RemoveOwnFeesController::class)->middleware($change)->name('fees.remove-own');

    Route::get('cod', ListCodSettingsController::class)->middleware($look)->name('cod.index');
    Route::get('cod/history', ListCodHistoryController::class)->middleware($look)->name('cod.history');
    Route::put('cod/default', SaveDefaultCodController::class)->middleware($change)->name('cod.default.update');
    Route::put('cod/cities/{city_id}', SaveCityCodController::class)->middleware($change)->name('cod.cities.update');
    Route::post('cod/cities/{city_id}/remove', RemoveCityCodController::class)->middleware($change)->name('cod.cities.remove');
});

// Commission of vendors. Finance staff work with it, so it has their permission.
Route::prefix('pricing/commission')->name('pricing.commission.')->middleware('auth:staff')->group(function (): void {
    $look = 'staff.permission:finance.commission.view';
    $change = 'staff.permission:finance.commission.edit';
    Route::get('/', ShowDefaultRateController::class)->middleware($look)->name('show');
    Route::get('history', ListCommissionHistoryController::class)->middleware($look)->name('history');
    Route::put('default', SaveDefaultRateController::class)->middleware($change)->name('default.update');
    Route::get('vendor-rates', ListVendorRatesController::class)->middleware($look)->name('vendor-rates.index');
    Route::get('vendor-rates/{vendor_id}', ShowVendorRateController::class)->middleware($look)->name('vendor-rates.show');
    Route::put('vendor-rates/{vendor_id}', SaveVendorRateController::class)->middleware($change)->name('vendor-rates.update');
    Route::post('vendor-rates/{vendor_id}/remove', RemoveVendorRateController::class)->middleware($change)->name('vendor-rates.remove');
});

// Coupons and what they cost (KAN-443)  ->  Rules: docs/coupons.md
Route::prefix('pricing/coupons')->name('pricing.coupons.')->middleware('auth:staff')->group(function (): void {
    $can = fn (string $action): string => "staff.permission:pricing.coupons.{$action}";
    Route::get('/', ListCouponsController::class)->middleware($can('view'))->name('index');
    Route::post('/', CreateCouponController::class)->middleware($can('create'))->name('store');
    Route::get('report', ShowCouponReportController::class)->middleware($can('view'))->name('report');
    Route::get('{coupon}', ShowCouponController::class)->middleware($can('view'))->name('show');
    Route::patch('{coupon}', UpdateCouponController::class)->middleware($can('edit'))->name('update');
    Route::delete('{coupon}', DeleteCouponController::class)->middleware($can('delete'))->name('destroy');
    Route::post('{coupon}/switch-off', SwitchCouponOffController::class)->middleware($can('edit'))->name('switch-off');
    Route::post('{coupon}/switch-on', SwitchCouponOnController::class)->middleware($can('edit'))->name('switch-on');
    Route::get('{coupon}/history', ListCouponHistoryController::class)->middleware($can('view'))->name('history');
    Route::get('{coupon}/uses', ListCouponUsesController::class)->middleware($can('view'))->name('uses');
});
