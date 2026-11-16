<?php

use App\Http\Controllers\SessionController;
use App\Http\Controllers\Catalog\ProductController;
use App\Http\Controllers\Catalog\CatalogNameController;
use App\Http\Controllers\Catalog\ProductImageController;
use App\Http\Controllers\Inventory\SupplierController;
use App\Http\Controllers\Inventory\ReceiptController;
use App\Http\Controllers\Inventory\StockController;
use App\Http\Controllers\Inventory\AdjustmentController;
use Illuminate\Support\Facades\Route;

Route::get('/dang-nhap', [SessionController::class, 'create'])->name('login')->block(15, 15);
Route::post('/dang-nhap', [SessionController::class, 'store'])->middleware('throttle:5,1')->block(15, 15);
Route::post('/dang-xuat', [SessionController::class, 'destroy'])->name('logout')->block(15, 15);
Route::get('/', fn () => view('home'))->middleware('supabase.auth')->name('home')->block(15, 15);

Route::middleware('supabase.auth')->prefix('danh-muc')->name('catalog.')->group(function () {
    Route::get('/san-pham', [ProductController::class, 'index'])->name('products.index');
    Route::get('/san-pham/tao', [ProductController::class, 'create'])->name('products.create');
    Route::post('/san-pham', [ProductController::class, 'store'])->name('products.store');
    Route::get('/san-pham/{product}/sua', [ProductController::class, 'edit'])->whereUuid('product')->name('products.edit');
    Route::put('/san-pham/{product}', [ProductController::class, 'update'])->whereUuid('product')->name('products.update');
    Route::post('/san-pham/{product}/anh', [ProductImageController::class, 'store'])->whereUuid('product')->name('images.store');
    Route::get('/san-pham/{product}/anh/{image}', [ProductImageController::class, 'show'])->whereUuid(['product', 'image'])->name('images.show');
    Route::post('/san-pham/{product}/anh/{image}/dai-dien', [ProductImageController::class, 'primary'])->whereUuid(['product', 'image'])->name('images.primary');
    Route::post('/san-pham/{product}/anh/{image}/sap-xep', [ProductImageController::class, 'move'])->whereUuid(['product', 'image'])->name('images.move');
    Route::delete('/san-pham/{product}/anh/{image}', [ProductImageController::class, 'destroy'])->whereUuid(['product', 'image'])->name('images.destroy');
    Route::get('/{kind}', [CatalogNameController::class, 'index'])->whereIn('kind', ['groups', 'brands'])->name('names.index');
    Route::post('/{kind}', [CatalogNameController::class, 'store'])->whereIn('kind', ['groups', 'brands'])->name('names.store');
    Route::put('/{kind}/{item}', [CatalogNameController::class, 'update'])->whereIn('kind', ['groups', 'brands'])->whereUuid('item')->name('names.update');
    Route::delete('/{kind}/{item}', [CatalogNameController::class, 'destroy'])->whereIn('kind', ['groups', 'brands'])->whereUuid('item')->name('names.destroy');
});

Route::middleware('supabase.auth')->name('inventory.')->group(function () {
    Route::get('/dieu-chinh-kho', [AdjustmentController::class, 'index'])->name('adjustments.index');
    Route::get('/dieu-chinh-kho/tao', [AdjustmentController::class, 'create'])->name('adjustments.create');
    Route::post('/dieu-chinh-kho', [AdjustmentController::class, 'store'])->name('adjustments.store');
    Route::get('/dieu-chinh-kho/{adjustment}', [AdjustmentController::class, 'show'])->whereUuid('adjustment')->name('adjustments.show');
    Route::get('/dieu-chinh-kho/{adjustment}/sua', [AdjustmentController::class, 'edit'])->whereUuid('adjustment')->name('adjustments.edit');
    Route::put('/dieu-chinh-kho/{adjustment}', [AdjustmentController::class, 'update'])->whereUuid('adjustment')->name('adjustments.update');
    Route::post('/dieu-chinh-kho/{adjustment}/dong', [AdjustmentController::class, 'line'])->whereUuid('adjustment')->name('adjustments.line');
    Route::delete('/dieu-chinh-kho/{adjustment}/dong/{line}', [AdjustmentController::class, 'deleteLine'])->whereUuid(['adjustment', 'line'])->name('adjustments.line.destroy');
    Route::post('/dieu-chinh-kho/{adjustment}/chot', [AdjustmentController::class, 'confirm'])->whereUuid('adjustment')->name('adjustments.confirm');
    Route::post('/dieu-chinh-kho/{adjustment}/huy', [AdjustmentController::class, 'cancel'])->whereUuid('adjustment')->name('adjustments.cancel');
    Route::get('/ton-kho', [StockController::class, 'index'])->name('stock.index');
    Route::get('/ton-kho/{product}/lich-su', [StockController::class, 'history'])->whereUuid('product')->name('stock.history');
    Route::get('/nha-cung-cap', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('/nha-cung-cap', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::get('/nha-cung-cap/{supplier}/sua', [SupplierController::class, 'edit'])->whereUuid('supplier')->name('suppliers.edit');
    Route::put('/nha-cung-cap/{supplier}', [SupplierController::class, 'update'])->whereUuid('supplier')->name('suppliers.update');
    Route::delete('/nha-cung-cap/{supplier}', [SupplierController::class, 'destroy'])->whereUuid('supplier')->name('suppliers.destroy');
    Route::get('/phieu-nhap', [ReceiptController::class, 'index'])->name('receipts.index');
    Route::get('/phieu-nhap/tao', [ReceiptController::class, 'create'])->name('receipts.create');
    Route::post('/phieu-nhap', [ReceiptController::class, 'store'])->name('receipts.store');
    Route::get('/phieu-nhap/{receipt}', [ReceiptController::class, 'show'])->whereUuid('receipt')->name('receipts.show');
    Route::get('/phieu-nhap/{receipt}/sua', [ReceiptController::class, 'edit'])->whereUuid('receipt')->name('receipts.edit');
    Route::put('/phieu-nhap/{receipt}', [ReceiptController::class, 'update'])->whereUuid('receipt')->name('receipts.update');
    Route::delete('/phieu-nhap/{receipt}', [ReceiptController::class, 'destroy'])->whereUuid('receipt')->name('receipts.destroy');
    Route::post('/phieu-nhap/{receipt}/xac-nhan', [ReceiptController::class, 'confirm'])->whereUuid('receipt')->name('receipts.confirm');
    Route::post('/phieu-nhap/{receipt}/huy', [ReceiptController::class, 'cancel'])->whereUuid('receipt')->name('receipts.cancel');
    Route::post('/phieu-nhap/{receipt}/dong', [ReceiptController::class, 'line'])->whereUuid('receipt')->name('receipts.line');
    Route::delete('/phieu-nhap/{receipt}/dong/{line}', [ReceiptController::class, 'deleteLine'])->whereUuid(['receipt', 'line'])->name('receipts.line.destroy');
});
