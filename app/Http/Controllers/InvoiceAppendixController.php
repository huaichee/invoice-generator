<?php

namespace App\Http\Controllers;

use App\Actions\Invoices\AttachAppendix;
use App\Http\Requests\StoreInvoiceAppendixRequest;
use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceAppendixController extends Controller
{
    /**
     * Attach uploaded files to the end of the invoice's appendices.
     */
    public function store(StoreInvoiceAppendixRequest $request, Invoice $invoice, AttachAppendix $attachAppendix): RedirectResponse
    {
        /** @var array<int, UploadedFile> $files */
        $files = $request->file('files', []);

        foreach ($files as $file) {
            $attachAppendix->handle($invoice, $file);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('{1} Appendix added.|[2,*] :count appendices added.', count($files))]);

        return back();
    }

    /**
     * Show the appendix file in the browser.
     */
    public function show(Request $request, Invoice $invoice, Media $appendix): StreamedResponse
    {
        Gate::authorize('view', $invoice);

        return $appendix->toInlineResponse($request);
    }

    /**
     * Remove the appendix and its file.
     */
    public function destroy(Invoice $invoice, Media $appendix): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        $appendix->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appendix removed.')]);

        return back();
    }
}
