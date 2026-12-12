<?php

use App\Http\Controllers\AnimalQrController;
use App\Http\Controllers\FarmSwitchController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\SaleInvoiceController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::get('/admin/locale/{locale}', LocaleController::class)->name('locale.switch');

Route::middleware('auth')->group(function (): void {
    Route::get('/admin/farm-switch/{farmId?}', FarmSwitchController::class)->name('farm.switch');
    Route::get('/admin/sales/{sale}/invoice', SaleInvoiceController::class)->name('sales.invoice');

    Route::get('/admin/qr/scan/{tagNo}', [AnimalQrController::class, 'scan'])->name('animals.qr-scan');
    Route::get('/admin/qr/sheet', [AnimalQrController::class, 'sheet'])->name('animals.qr-sheet');
    Route::get('/admin/qr/animal/{animal}', [AnimalQrController::class, 'card'])->name('animals.qr-card');
});
