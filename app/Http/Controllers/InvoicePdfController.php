<?php

namespace App\Http\Controllers;

use App\Actions\Invoices\ExportInvoicePdf;
use App\Exceptions\AppendixUnreadableException;
use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\HeaderUtils;

class InvoicePdfController extends Controller
{
    /**
     * Export the invoice with its appendices as one PDF.
     *
     * The PDF opens in the browser unless "download" is requested.
     */
    public function __invoke(Request $request, Invoice $invoice, ExportInvoicePdf $exportInvoicePdf): Response|RedirectResponse
    {
        Gate::authorize('view', $invoice);

        try {
            $pdf = $exportInvoicePdf->handle($invoice);
        } catch (AppendixUnreadableException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return to_route('invoices.show', $invoice);
        }

        $fileName = 'Invoice '.preg_replace('/[^A-Za-z0-9._-]+/', '-', $invoice->number).'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(
                $request->boolean('download') ? HeaderUtils::DISPOSITION_ATTACHMENT : HeaderUtils::DISPOSITION_INLINE,
                $fileName,
            ),
        ]);
    }
}
