<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCounterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('counters.edit');
    }

    public function rules(): array
    {
        $counterId = $this->route('counter')?->id;

        return [
            'branch_id' => ['required', 'exists:branches,id'],
            'code' => ['required', 'string', 'max:50', Rule::unique('counters', 'code')->ignore($counterId)],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'is_active' => ['boolean'],
        ];
    }
}
