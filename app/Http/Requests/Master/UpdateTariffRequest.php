<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTariffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('tariffs.edit');
    }

    public function rules(): array
    {
        $tariffId = $this->route('tariff')?->id;

        return [
            'vehicle_type_id' => ['required', 'exists:vehicle_types,id'],
            'code' => ['required', 'string', 'max:50', Rule::unique('tariffs', 'code')->ignore($tariffId)],
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'effective_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:effective_date'],
            'is_active' => ['boolean'],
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
