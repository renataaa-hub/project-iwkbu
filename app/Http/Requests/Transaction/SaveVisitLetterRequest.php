<?php

namespace App\Http\Requests\Transaction;

use Illuminate\Foundation\Http\FormRequest;

class SaveVisitLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('visits.manage');
    }

    public function rules(): array
    {
        return [
            'letter_number' => ['required', 'string', 'max:100'],
            'letter_date' => ['required', 'date'],
            'visit_date' => ['required', 'date'],
            'officers' => ['required', 'array', 'min:1'],
            'officers.*.name' => ['nullable', 'string', 'max:150'],
            'officers.*.nip' => ['nullable', 'string', 'max:50'],
            'officers.*.position' => ['nullable', 'string', 'max:100'],
            'letter_notes' => ['nullable', 'string', 'max:3000'],
            'signer_name' => ['required', 'string', 'max:150'],
            'signer_position' => ['required', 'string', 'max:150'],
            'signer_nip' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $named = collect($this->input('officers', []))->filter(fn ($o) => trim($o['name'] ?? '') !== '');
            if ($named->isEmpty()) {
                $validator->errors()->add('officers', 'Isi minimal satu petugas yang ditugaskan.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'letter_number' => 'nomor surat',
            'letter_date' => 'tanggal surat',
            'visit_date' => 'tanggal kunjungan',
            'officers' => 'petugas',
            'letter_notes' => 'uraian tugas tambahan',
            'signer_name' => 'nama pemberi perintah',
            'signer_position' => 'jabatan pemberi perintah',
            'signer_nip' => 'NIP pemberi perintah',
        ];
    }
}
