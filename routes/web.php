<?php

use App\Http\Controllers\LocaleController;
use App\Http\Controllers\SaleInvoiceController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::get('/admin/locale/{locale}', LocaleController::class)->name('locale.switch');

Route::middleware('auth')->group(function (): void {
    Route::get('/admin/sales/{sale}/invoice', SaleInvoiceController::class)->name('sales.invoice');
});
