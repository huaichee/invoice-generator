<?php

namespace App\Http\Requests;

use App\Concerns\InvoiceValidationRules;
use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\File;

class StoreInvoiceAppendixRequest extends FormRequest
{
    use InvoiceValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        Gate::authorize('update', $this->invoice());

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, File|string>>
     */
    public function rules(): array
    {
        $remaining = max(0, 20 - $this->invoice()->appendices()->count());

        return [
            'files' => ['required', 'array', 'min:1', 'max:'.$remaining],
            'files.*' => $this->appendixFileRules(),
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->invoiceMessages(),
            'files.max' => 'An invoice can have at most 20 appendices.',
        ];
    }

    public function invoice(): Invoice
    {
        /** @var Invoice */
        return $this->route('invoice');
    }
}
