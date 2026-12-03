<?php

namespace App\Http\Requests;

use App\Concerns\InvoiceValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Rules\Unique;

class StoreInvoiceRequest extends FormRequest
{
    use InvoiceValidationRules;

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('currency'))) {
            $this->merge(['currency' => Str::upper(trim($this->input('currency')))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, File|Unique|ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            ...$this->invoiceRules($this->user()->id),
            'appendices' => ['nullable', 'array', 'max:20'],
            'appendices.*' => $this->appendixFileRules(),
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->invoiceMessages();
    }
}
