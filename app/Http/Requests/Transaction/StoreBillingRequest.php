<?php

namespace App\Http\Requests\Transaction;

use Illuminate\Foundation\Http\FormRequest;

class StoreBillingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('billings.create');
    }

    public function rules(): array
    {
        return [
            'company_id' => ['required', 'exists:companies,id'],
            'billing_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'billing_month' => ['required', 'integer', 'min:1', 'max:12'],
            'vehicle_ids' => ['required', 'array', 'min:1'],
            'vehicle_ids.*' => ['exists:vehicles,id'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
