<?php

namespace App\Http\Requests\Transaction;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('payments.create');
    }

    public function rules(): array
    {
        return [
            'billing_id' => ['required', 'exists:billings,id'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'bank_name' => ['nullable', 'required_if:payment_method,TRANSFER', 'string', 'max:50'],
            'account_number' => ['nullable', 'required_if:payment_method,TRANSFER', 'string', 'max:50'],
            'account_name' => ['nullable', 'required_if:payment_method,TRANSFER', 'string', 'max:100'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'proof_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'], // max 5MB
            'notes' => ['nullable', 'string'],
        ];
    }
    
    protected function prepareForValidation()
    {
        if ($this->has('amount')) {
            $this->merge([
                'amount' => preg_replace('/[^0-9]/', '', $this->amount)
            ]);
        }
    }
}
