<?php

namespace App\Http\Requests\Transaction;

use Illuminate\Foundation\Http\FormRequest;

class StoreBillingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('billings.generate');
    }

    public function rules(): array
    {
        return [
            'company_id' => ['required', 'exists:companies,id'],
            'vehicle_ids' => ['required', 'array', 'min:1'],
            'vehicle_ids.*' => ['exists:vehicles,id'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
