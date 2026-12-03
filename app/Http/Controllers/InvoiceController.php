<?php

namespace App\Http\Controllers;

use App\Actions\Invoices\AttachAppendix;
use App\Actions\Invoices\GenerateInvoiceNumber;
use App\Enums\LineItemSuggestionStatus;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Jobs\ReadAppendixLineItem;
use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class InvoiceController extends Controller
{
    /**
     * Display the user's invoices, newest first.
     */
    public function index(Request $request): Response
    {
        $invoices = $request->user()->invoices()
            ->with('items')
            ->withCount('appendices')
            ->latest('issue_date')
            ->latest('id')
            ->paginate(15)
            ->through(fn (Invoice $invoice): array => InvoiceResource::make($invoice)->resolve($request));

        return Inertia::render('invoices/index', [
            'invoices' => $invoices,
        ]);
    }

    /**
     * Show the form for creating a new invoice.
     *
     * The sender details, currency and tax rate are carried over from the user's latest invoice.
     */
    public function create(Request $request, GenerateInvoiceNumber $generateInvoiceNumber): Response
    {
        $user = $request->user();
        $latestInvoice = $user->invoices()->latest('id')->first();

        return Inertia::render('invoices/create', [
            'defaults' => [
                'number' => $generateInvoiceNumber->handle($user),
                'issue_date' => today()->toDateString(),
                'due_date' => today()->addDays(30)->toDateString(),
                'currency' => $latestInvoice->currency ?? config()->string('invoices.default_currency'),
                'from_name' => $latestInvoice->from_name ?? $user->name,
                'from_details' => $latestInvoice->from_details ?? '',
                'tax_rate' => $latestInvoice->tax_rate ?? '0',
            ],
        ]);
    }

    /**
     * Store a newly created invoice with its line items and appendices.
     */
    public function store(StoreInvoiceRequest $request, AttachAppendix $attachAppendix): RedirectResponse
    {
        $invoice = DB::transaction(function () use ($request): Invoice {
            $invoice = $request->user()->invoices()->create($request->safe()->except(['items', 'appendices']));

            /** @var array<int, array{description: string, quantity: numeric-string, unit_price: numeric-string}> $items */
            $items = $request->validated('items');
            $invoice->replaceItems($items);

            return $invoice;
        });

        /** @var array<int, UploadedFile> $appendices */
        $appendices = $request->file('appendices', []);

        foreach ($appendices as $appendix) {
            $attachAppendix->handle($invoice, $appendix);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invoice created.')]);

        return to_route('invoices.show', $invoice);
    }

    /**
     * Display the invoice.
     */
    public function show(Request $request, Invoice $invoice): Response
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['items', 'appendices']);

        return Inertia::render('invoices/show', [
            'invoice' => InvoiceResource::make($invoice)->resolve($request),
        ]);
    }

    /**
     * Show the form for editing the invoice.
     */
    public function edit(Request $request, Invoice $invoice): Response
    {
        Gate::authorize('update', $invoice);

        $invoice->load(['items', 'appendices']);

        return Inertia::render('invoices/edit', [
            'invoice' => InvoiceResource::make($invoice)->resolve($request),
        ]);
    }

    /**
     * Update the invoice and replace its line items.
     *
     * Suggestions from appendices that the user added to the items are marked as added.
     */
    public function update(UpdateInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        DB::transaction(function () use ($request, $invoice): void {
            $invoice->update($request->safe()->except(['items', 'added_suggestions']));

            /** @var array<int, array{description: string, quantity: numeric-string, unit_price: numeric-string}> $items */
            $items = $request->validated('items');
            $invoice->replaceItems($items);

            $invoice->appendices()
                ->whereKey($request->validated('added_suggestions', []))
                ->get()
                ->each(fn (Media $appendix) => $appendix->setCustomProperty(ReadAppendixLineItem::PROPERTY, [
                    ...(array) $appendix->getCustomProperty(ReadAppendixLineItem::PROPERTY, []),
                    'status' => LineItemSuggestionStatus::Added->value,
                ])->save());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invoice updated.')]);

        return to_route('invoices.show', $invoice);
    }

    /**
     * Delete the invoice along with its appendices.
     */
    public function destroy(Invoice $invoice): RedirectResponse
    {
        Gate::authorize('delete', $invoice);

        $invoice->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invoice deleted.')]);

        return to_route('invoices.index');
    }
}
