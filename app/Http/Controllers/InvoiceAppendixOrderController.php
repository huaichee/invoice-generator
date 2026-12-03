<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class InvoiceAppendixOrderController extends Controller
{
    /**
     * Set the order the appendices are printed in.
     */
    public function __invoke(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        $appendixIds = $invoice->appendices()->pluck('id');

        /** @var array{order: list<int>} $validated */
        $validated = $request->validate([
            'order' => ['required', 'array', 'size:'.$appendixIds->count()],
            'order.*' => ['required', 'integer', 'distinct', Rule::in($appendixIds->all())],
        ]);

        Media::setNewOrder($validated['order']);

        return back();
    }
}
