<?php

use App\Http\Controllers\InvoiceAppendixController;
use App\Http\Controllers\InvoiceAppendixOrderController;
use App\Http\Controllers\InvoiceAppendixSuggestionController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoiceDuplicateController;
use App\Http\Controllers\InvoicePdfController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/invoices')->name('home');

Route::resource('invoices', InvoiceController::class);

Route::post('invoices/{invoice}/duplicate', [InvoiceDuplicateController::class, 'store'])
    ->name('invoices.duplicate');

Route::get('invoices/{invoice}/pdf', InvoicePdfController::class)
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

Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');
