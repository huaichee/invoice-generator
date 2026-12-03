<?php

namespace App\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Rules\Unique;

trait InvoiceValidationRules
{
    /**
     * Get the validation rules used to validate an invoice and its line items.
     *
     * @return array<string, array<int, Unique|ValidationRule|array<mixed>|string>>
     */
    protected function invoiceRules(int $userId, ?int $ignoreInvoiceId = null): array
    {
        return [
            'number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('invoices', 'number')
                    ->where('user_id', $userId)
                    ->ignore($ignoreInvoiceId),
            ],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
            'from_name' => ['required', 'string', 'max:255'],
            'from_details' => ['nullable', 'string', 'max:2000'],
            'bill_to_name' => ['required', 'string', 'max:255'],
            'bill_to_details' => ['nullable', 'string', 'max:2000'],
            'tax_rate' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:999999.99'],
            'items.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:-99999999.99', 'max:99999999.99'],
        ];
    }

    /**
     * Get the validation rules for a single uploaded appendix file.
     *
     * @return array<int, File|string>
     */
    protected function appendixFileRules(): array
    {
        return [
            'required',
            File::types(['pdf', 'png', 'jpg', 'jpeg'])
                ->max(config()->integer('invoices.appendix_max_kilobytes')),
        ];
    }

    /**
     * Get the custom messages for invoice validation errors.
     *
     * @return array<string, string>
     */
    protected function invoiceMessages(): array
    {
        return [
            'currency.regex' => 'The currency must be a 3-letter code, such as USD.',
            'items.required' => 'Add at least one line item.',
            'items.*.description.required' => 'Each line item needs a description.',
            'items.*.quantity.gt' => 'The quantity must be greater than 0.',
            'appendices.*.mimes' => 'Appendices must be PDF, PNG or JPEG files.',
            'files.*.mimes' => 'Appendices must be PDF, PNG or JPEG files.',
        ];
    }
}
