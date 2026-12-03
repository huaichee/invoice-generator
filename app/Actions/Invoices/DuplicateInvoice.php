<?php

namespace App\Actions\Invoices;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\DB;

class DuplicateInvoice
{
    public function __construct(private GenerateInvoiceNumber $generateInvoiceNumber) {}

    /**
     * Copy the invoice and its line items into a new invoice dated today.
     *
     * The new invoice gets the next free number and keeps the original payment term.
     * Appendices are not copied: they are other services' bills for the original
     * period, so each month's invoice gets its own.
     */
    public function handle(Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($invoice): Invoice {
            $paymentTermInDays = $invoice->due_date === null
                ? null
                : (int) $invoice->issue_date->diffInDays($invoice->due_date);

            $copy = $invoice->replicate(['number', 'issue_date', 'due_date']);
            $copy->number = $this->generateInvoiceNumber->handle();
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

            return $copy;
        });
    }
}
