<?php

declare(strict_types=1);

use App\Modules\Inventory\Http\Controllers\Admin\Adjustments\ApproveAdjustmentController;
use App\Modules\Inventory\Http\Controllers\Admin\Adjustments\CreateAdjustmentController;
use App\Modules\Inventory\Http\Controllers\Admin\Adjustments\ListAdjustmentsController;
use App\Modules\Inventory\Http\Controllers\Admin\Adjustments\RejectAdjustmentController;
use App\Modules\Inventory\Http\Controllers\Admin\Adjustments\ReverseAdjustmentController;
use App\Modules\Inventory\Http\Controllers\Admin\Adjustments\ShowAdjustmentController;
use App\Modules\Inventory\Http\Controllers\Admin\Counts\AddProductController;
use App\Modules\Inventory\Http\Controllers\Admin\Counts\ApproveCountController;
use App\Modules\Inventory\Http\Controllers\Admin\Counts\CancelCountController;
use App\Modules\Inventory\Http\Controllers\Admin\Counts\CountPiecesController;
use App\Modules\Inventory\Http\Controllers\Admin\Counts\FinishCountingController;
use App\Modules\Inventory\Http\Controllers\Admin\Counts\ListCountLinesController;
use App\Modules\Inventory\Http\Controllers\Admin\Counts\ListCountsController;
use App\Modules\Inventory\Http\Controllers\Admin\Counts\RejectCountController;
use App\Modules\Inventory\Http\Controllers\Admin\Counts\ShowCountController;
use App\Modules\Inventory\Http\Controllers\Admin\Counts\ShowCountSizeController;
use App\Modules\Inventory\Http\Controllers\Admin\Counts\StartCountController;
use App\Modules\Inventory\Http\Controllers\Admin\Ledger\ListMovementsController;
use App\Modules\Inventory\Http\Controllers\Admin\Ledger\ShowMovementController;
use App\Modules\Inventory\Http\Controllers\Admin\ListLowStockController;
use App\Modules\Inventory\Http\Controllers\Admin\Stock\ListReservedPiecesController;
use App\Modules\Inventory\Http\Controllers\Admin\Stock\ListStockController;
use App\Modules\Inventory\Http\Controllers\Admin\Stock\SetReorderLevelController;
use App\Modules\Inventory\Http\Controllers\Admin\Stock\SetReorderLevelsController;
use App\Modules\Inventory\Http\Controllers\Admin\Stock\ShowStockItemController;
use App\Modules\Inventory\Http\Controllers\Admin\Stock\StopKeepingController;
use Illuminate\Support\Facades\Route;

/*
 * Admin API v1 of the Inventory module: the stock of our own stores (KAN-500)  ->  /admin/v1/inventory/...
 * Rules: docs/stock.md
 */
Route::prefix('inventory')->name('inventory.')->middleware('auth:staff')->group(function (): void {
    $can = fn (string $permission): string => "staff.permission:inventory.{$permission}";

    Route::get('stock', ListStockController::class)->middleware($can('overview.view'))->name('stock.index');
    Route::put('stock/reorder-levels', SetReorderLevelsController::class)->middleware($can('overview.edit'))->name('stock.reorder-levels');
    Route::get('stock/{stock_item}', ShowStockItemController::class)->middleware($can('overview.view'))->name('stock.show');
    Route::get('stock/{stock_item}/reserved', ListReservedPiecesController::class)->middleware($can('overview.view'))->name('stock.reserved');
    Route::put('stock/{stock_item}/reorder-level', SetReorderLevelController::class)->middleware($can('overview.edit'))->name('stock.reorder-level');
    Route::post('stock/{stock_item}/stop-keeping', StopKeepingController::class)->middleware($can('overview.edit'))->name('stock.stop-keeping');

    Route::get('low-stock', ListLowStockController::class)->middleware($can('alerts.view'))->name('low-stock.index');

    Route::get('movements', ListMovementsController::class)->middleware($can('ledger.view'))->name('movements.index');
    Route::get('movements/{stock_movement}', ShowMovementController::class)->middleware($can('ledger.view'))->name('movements.show');

    Route::get('adjustments', ListAdjustmentsController::class)->middleware($can('adjustments.view'))->name('adjustments.index');
    Route::post('adjustments', CreateAdjustmentController::class)->middleware($can('adjustments.create'))->name('adjustments.store');
    Route::get('adjustments/{stock_adjustment}', ShowAdjustmentController::class)->middleware($can('adjustments.view'))->name('adjustments.show');
    Route::post('adjustments/{stock_adjustment}/approve', ApproveAdjustmentController::class)->middleware($can('adjustments.approve'))->name('adjustments.approve');
    Route::post('adjustments/{stock_adjustment}/reject', RejectAdjustmentController::class)->middleware($can('adjustments.approve'))->name('adjustments.reject');
    Route::post('adjustments/{stock_adjustment}/reverse', ReverseAdjustmentController::class)->middleware($can('adjustments.create'))->name('adjustments.reverse');

    Route::get('counts', ListCountsController::class)->middleware($can('audits.view'))->name('counts.index');
    Route::post('counts', StartCountController::class)->middleware($can('audits.create'))->name('counts.store');
    Route::get('counts/size', ShowCountSizeController::class)->middleware($can('audits.create'))->name('counts.size');
    Route::get('counts/{stock_count}', ShowCountController::class)->middleware($can('audits.view'))->name('counts.show');
    Route::get('counts/{stock_count}/lines', ListCountLinesController::class)->middleware($can('audits.view'))->name('counts.lines.index');
    Route::post('counts/{stock_count}/lines', AddProductController::class)->middleware($can('audits.edit'))->name('counts.lines.store');
    Route::put('counts/{stock_count}/lines/{count_line}', CountPiecesController::class)->middleware($can('audits.edit'))->name('counts.lines.update');
    Route::post('counts/{stock_count}/finish', FinishCountingController::class)->middleware($can('audits.edit'))->name('counts.finish');
    Route::post('counts/{stock_count}/cancel', CancelCountController::class)->middleware($can('audits.edit'))->name('counts.cancel');
    Route::post('counts/{stock_count}/approve', ApproveCountController::class)->middleware($can('audits.approve'))->name('counts.approve');
    Route::post('counts/{stock_count}/reject', RejectCountController::class)->middleware($can('audits.approve'))->name('counts.reject');
});
