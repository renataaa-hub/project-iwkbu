<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCounterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('counters.create');
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'exists:branches,id'],
            'code' => ['required', 'string', 'max:50', 'unique:counters,code'],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'is_active' => ['boolean'],
        ];
    }
}
