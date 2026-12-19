<?php

namespace App\Http\Requests\Transaction;

use Illuminate\Foundation\Http\FormRequest;

class StoreRekapPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('rekap-pembayaran.create');
    }

    public function rules(): array
    {
        return [
            'vehicle_id'   => ['required', 'integer', 'exists:vehicles,id'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'proof_file'   => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'], // max 5MB
            'amount'       => ['nullable', 'numeric', 'min:0'],
            'notes'        => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_id.required'   => 'Kendaraan wajib dipilih.',
            'vehicle_id.exists'     => 'Kendaraan tidak ditemukan.',
            'payment_date.required' => 'Tanggal pembayaran wajib diisi.',
            'payment_date.before_or_equal' => 'Tanggal pembayaran tidak boleh lebih dari hari ini.',
            'proof_file.required'   => 'Bukti foto pembayaran wajib diupload.',
            'proof_file.mimes'      => 'Bukti foto harus berformat JPG, JPEG, atau PNG.',
            'proof_file.max'        => 'Ukuran file maksimal 5MB.',
            'amount.numeric'        => 'Nominal harus berupa angka.',
            'amount.min'            => 'Nominal tidak boleh negatif.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Bersihkan format angka jika ada (misal: "1.000.000" → "1000000")
        if ($this->has('amount') && $this->amount !== null && $this->amount !== '') {
            $this->merge([
                'amount' => preg_replace('/[^0-9]/', '', $this->amount) ?: null,
            ]);
        }
    }
}
