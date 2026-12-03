<?php

namespace App\Actions\Invoices;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class DuplicateInvoice
{
    public function __construct(private GenerateInvoiceNumber $generateInvoiceNumber) {}

    /**
     * Copy the invoice, its line items and its appendices into a new invoice dated today.
     *
     * The new invoice gets the next free number and keeps the original payment term.
     */
    public function handle(Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($invoice): Invoice {
            $paymentTermInDays = $invoice->due_date === null
                ? null
                : (int) $invoice->issue_date->diffInDays($invoice->due_date);

            $copy = $invoice->replicate(['number', 'issue_date', 'due_date']);
            $copy->number = $this->generateInvoiceNumber->handle($invoice->user);
            $copy->issue_date = today();
            $copy->due_date = $paymentTermInDays === null ? null : today()->addDays($paymentTermInDays);
            $copy->save();

            $copy->items()->createMany(
                $invoice->items->map(fn (InvoiceItem $item): array => $item->only([
                    'position',
                    'description',
                    'quantity',
                    'unit_price',
                ]))->all(),
            );

            $invoice->appendices->each(
                fn (Media $appendix): Media => $appendix->copy($copy, Invoice::APPENDIX_COLLECTION, config()->string('invoices.appendix_disk')),
            );

            return $copy;
        });
    }
}
