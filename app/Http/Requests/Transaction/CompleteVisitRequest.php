<?php

namespace App\Http\Requests\Transaction;

use Illuminate\Foundation\Http\FormRequest;

class CompleteVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('visits.manage');
    }

    public function rules(): array
    {
        return [
            'completion_notes' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
