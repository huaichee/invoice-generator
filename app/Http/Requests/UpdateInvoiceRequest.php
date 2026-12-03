<?php

namespace App\Http\Requests;

use App\Concerns\InvoiceValidationRules;
use App\Models\Invoice;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\Unique;

class UpdateInvoiceRequest extends FormRequest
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
     * @return array<string, array<int, In|Unique|ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            ...$this->invoiceRules($this->user()->id, $this->invoice()->id),
            'added_suggestions' => ['nullable', 'array'],
            'added_suggestions.*' => ['integer', Rule::in($this->invoice()->appendices()->pluck('id')->all())],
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

    public function invoice(): Invoice
    {
        /** @var Invoice */
        return $this->route('invoice');
    }
}
