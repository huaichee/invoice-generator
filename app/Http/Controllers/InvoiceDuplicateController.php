<?php

namespace App\Http\Controllers;

use App\Actions\Invoices\DuplicateInvoice;
use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class InvoiceDuplicateController extends Controller
{
    /**
     * Create a copy of the invoice and open it for editing.
     */
    public function store(Invoice $invoice, DuplicateInvoice $duplicateInvoice): RedirectResponse
    {
        Gate::authorize('view', $invoice);

        $copy = $duplicateInvoice->handle($invoice);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invoice :number cloned as :copy.', [
            'number' => $invoice->number,
            'copy' => $copy->number,
        ])]);

        return to_route('invoices.edit', $copy);
    }
}
