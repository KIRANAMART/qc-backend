<?php

declare(strict_types=1);

use App\Modules\Inventory\Http\Controllers\Admin\Adjustments\ApproveAdjustmentController;
use App\Modules\Inventory\Http\Controllers\Admin\Adjustments\CreateAdjustmentController;
use App\Modules\Inventory\Http\Controllers\Admin\Adjustments\ListAdjustmentsController;
use App\Modules\Inventory\Http\Controllers\Admin\Adjustments\RejectAdjustmentController;
use App\Modules\Inventory\Http\Controllers\Admin\Adjustments\ReverseAdjustmentController;
use App\Modules\Inventory\Http\Controllers\Admin\Adjustments\ShowAdjustmentController;
use App\Modules\Inventory\Http\Controllers\Admin\Batches\BatchesByStoreController;
use App\Modules\Inventory\Http\Controllers\Admin\Batches\CorrectBatchController;
use App\Modules\Inventory\Http\Controllers\Admin\Batches\ListBatchesController;
use App\Modules\Inventory\Http\Controllers\Admin\Batches\ListItemBatchesController;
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
use App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders\AskForApprovalController;
use App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders\CancelPurchaseOrderController;
use App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders\ClosePurchaseOrderController;
use App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders\CopyPurchaseOrderController;
use App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders\CreatePurchaseOrderController;
use App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders\DeletePurchaseOrderController;
use App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders\DownloadPurchaseOrderController;
use App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders\FindProductsController;
use App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders\ListPurchaseOrdersController;
use App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders\SendBackController;
use App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders\SendPurchaseOrderController;
use App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders\ShowPurchaseOrderController;
use App\Modules\Inventory\Http\Controllers\Admin\PurchaseOrders\UpdatePurchaseOrderController;
use App\Modules\Inventory\Http\Controllers\Admin\Receipts\CountGoodsController;
use App\Modules\Inventory\Http\Controllers\Admin\Receipts\FinishReceiptController;
use App\Modules\Inventory\Http\Controllers\Admin\Receipts\ListExpectedController;
use App\Modules\Inventory\Http\Controllers\Admin\Receipts\ListReceiptsController;
use App\Modules\Inventory\Http\Controllers\Admin\Receipts\SaveInvoiceController;
use App\Modules\Inventory\Http\Controllers\Admin\Receipts\ShowReceiptController;
use App\Modules\Inventory\Http\Controllers\Admin\Receipts\StartReceiptController;
use App\Modules\Inventory\Http\Controllers\Admin\Receipts\ThrowAwayReceiptController;
use App\Modules\Inventory\Http\Controllers\Admin\Stock\ListReservedPiecesController;
use App\Modules\Inventory\Http\Controllers\Admin\Stock\ListStockController;
use App\Modules\Inventory\Http\Controllers\Admin\Stock\SetReorderLevelController;
use App\Modules\Inventory\Http\Controllers\Admin\Stock\SetReorderLevelsController;
use App\Modules\Inventory\Http\Controllers\Admin\Stock\ShowStockItemController;
use App\Modules\Inventory\Http\Controllers\Admin\Stock\StopKeepingController;
use App\Modules\Inventory\Http\Controllers\Admin\Suppliers\CreateSupplierController;
use App\Modules\Inventory\Http\Controllers\Admin\Suppliers\DeleteSupplierController;
use App\Modules\Inventory\Http\Controllers\Admin\Suppliers\ListSuppliersController;
use App\Modules\Inventory\Http\Controllers\Admin\Suppliers\ShowSupplierController;
use App\Modules\Inventory\Http\Controllers\Admin\Suppliers\SwitchOffSupplierController;
use App\Modules\Inventory\Http\Controllers\Admin\Suppliers\SwitchOnSupplierController;
use App\Modules\Inventory\Http\Controllers\Admin\Suppliers\UpdateSupplierController;
use Illuminate\Support\Facades\Route;

/*
 * Admin API v1 of the Inventory module: the stock of our own stores (KAN-500), suppliers, purchase orders, goods receipts and
 * batches (KAN-501)  ->  /admin/v1/inventory/...
 * Rules: docs/stock.md, docs/purchasing.md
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

    Route::get('suppliers', ListSuppliersController::class)->middleware($can('suppliers.view'))->name('suppliers.index');
    Route::post('suppliers', CreateSupplierController::class)->middleware($can('suppliers.create'))->name('suppliers.store');
    Route::get('suppliers/{supplier}', ShowSupplierController::class)->middleware($can('suppliers.view'))->name('suppliers.show');
    Route::put('suppliers/{supplier}', UpdateSupplierController::class)->middleware($can('suppliers.edit'))->name('suppliers.update');
    Route::delete('suppliers/{supplier}', DeleteSupplierController::class)->middleware($can('suppliers.delete'))->name('suppliers.destroy');
    Route::post('suppliers/{supplier}/switch-off', SwitchOffSupplierController::class)->middleware($can('suppliers.edit'))->name('suppliers.switch-off');
    Route::post('suppliers/{supplier}/switch-on', SwitchOnSupplierController::class)->middleware($can('suppliers.edit'))->name('suppliers.switch-on');

    Route::get('purchase-orders', ListPurchaseOrdersController::class)->middleware($can('purchase-orders.view'))->name('purchase-orders.index');
    Route::post('purchase-orders', CreatePurchaseOrderController::class)->middleware($can('purchase-orders.create'))->name('purchase-orders.store');
    Route::get('purchase-orders/products', FindProductsController::class)->middleware($can('purchase-orders.create'))->name('purchase-orders.products');
    Route::get('purchase-orders/{purchase_order}', ShowPurchaseOrderController::class)->middleware($can('purchase-orders.view'))->name('purchase-orders.show');
    Route::put('purchase-orders/{purchase_order}', UpdatePurchaseOrderController::class)->middleware($can('purchase-orders.edit'))->name('purchase-orders.update');
    Route::delete('purchase-orders/{purchase_order}', DeletePurchaseOrderController::class)->middleware($can('purchase-orders.delete'))->name('purchase-orders.destroy');
    Route::get('purchase-orders/{purchase_order}/pdf', DownloadPurchaseOrderController::class)->middleware($can('purchase-orders.view'))->name('purchase-orders.pdf');
    Route::post('purchase-orders/{purchase_order}/ask-for-approval', AskForApprovalController::class)->middleware($can('purchase-orders.edit'))->name('purchase-orders.ask-for-approval');
    Route::post('purchase-orders/{purchase_order}/send-back', SendBackController::class)->middleware($can('purchase-orders.approve'))->name('purchase-orders.send-back');
    Route::post('purchase-orders/{purchase_order}/send', SendPurchaseOrderController::class)->middleware($can('purchase-orders.edit'))->name('purchase-orders.send');
    Route::post('purchase-orders/{purchase_order}/cancel', CancelPurchaseOrderController::class)->middleware($can('purchase-orders.edit'))->name('purchase-orders.cancel');
    Route::post('purchase-orders/{purchase_order}/close', ClosePurchaseOrderController::class)->middleware($can('purchase-orders.edit'))->name('purchase-orders.close');
    Route::post('purchase-orders/{purchase_order}/copy', CopyPurchaseOrderController::class)->middleware($can('purchase-orders.create'))->name('purchase-orders.copy');

    Route::get('goods-receipts', ListReceiptsController::class)->middleware($can('inward.view'))->name('goods-receipts.index');
    Route::post('goods-receipts', StartReceiptController::class)->middleware($can('inward.create'))->name('goods-receipts.store');
    Route::get('goods-receipts/expected', ListExpectedController::class)->middleware($can('inward.view'))->name('goods-receipts.expected');
    Route::get('goods-receipts/{goods_receipt}', ShowReceiptController::class)->middleware($can('inward.view'))->name('goods-receipts.show');
    Route::put('goods-receipts/{goods_receipt}/invoice', SaveInvoiceController::class)->middleware($can('inward.create'))->name('goods-receipts.invoice');
    Route::put('goods-receipts/{goods_receipt}/lines/{receipt_line}', CountGoodsController::class)->middleware($can('inward.create'))->name('goods-receipts.lines.update');
    Route::post('goods-receipts/{goods_receipt}/finish', FinishReceiptController::class)->middleware($can('inward.create'))->name('goods-receipts.finish');
    Route::post('goods-receipts/{goods_receipt}/throw-away', ThrowAwayReceiptController::class)->middleware($can('inward.create'))->name('goods-receipts.throw-away');

    Route::get('batches', ListBatchesController::class)->middleware($can('batches.view'))->name('batches.index');
    Route::get('batches/by-store', BatchesByStoreController::class)->middleware($can('batches.view'))->name('batches.by-store');
    Route::patch('batches/{stock_batch}', CorrectBatchController::class)->middleware($can('batches.edit'))->name('batches.update');
    Route::get('stock/{stock_item}/batches', ListItemBatchesController::class)->middleware($can('batches.view'))->name('stock.batches');
});
