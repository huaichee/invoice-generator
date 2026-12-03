<?php

use App\Http\Controllers\InvoiceAppendixController;
use App\Http\Controllers\InvoiceAppendixOrderController;
use App\Http\Controllers\InvoiceAppendixSuggestionController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoiceDuplicateController;
use App\Http\Controllers\InvoicePdfController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/invoices')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('dashboard', '/invoices')->name('dashboard');

    Route::resource('invoices', InvoiceController::class);

    Route::post('invoices/{invoice}/duplicate', [InvoiceDuplicateController::class, 'store'])
        ->name('invoices.duplicate');

    Route::get('invoices/{invoice}/pdf', InvoicePdfController::class)
        ->middleware('throttle:30,1')
        ->name('invoices.pdf');

    Route::put('invoices/{invoice}/appendices/order', InvoiceAppendixOrderController::class)
        ->name('invoices.appendices.order');

    Route::scopeBindings()->group(function () {
        Route::resource('invoices.appendices', InvoiceAppendixController::class)
            ->only(['store', 'show', 'destroy'])
            ->parameters(['appendices' => 'appendix']);

        Route::delete('invoices/{invoice}/appendices/{appendix}/suggestion', [InvoiceAppendixSuggestionController::class, 'destroy'])
            ->name('invoices.appendices.suggestion.destroy');
    });
});

require __DIR__.'/settings.php';
