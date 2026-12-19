<?php

namespace App\Http\Requests\Transaction;

use Illuminate\Foundation\Http\FormRequest;

class UploadSignedLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('visits.manage');
    }

    public function rules(): array
    {
        return [
            'signed_letter' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:' . config('iwkbu.visit.max_signed_letter_size')],
        ];
    }

    public function attributes(): array
    {
        return ['signed_letter' => 'SPK bertanda tangan'];
    }
}
