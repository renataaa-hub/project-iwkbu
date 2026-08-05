<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Seeder untuk konfigurasi default sistem.
 */
class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // Billing
            ['group' => 'billing', 'key' => 'billing.due_days', 'value' => '30', 'type' => 'integer', 'description' => 'Jumlah hari jatuh tempo invoice'],
            ['group' => 'billing', 'key' => 'billing.invoice_prefix', 'value' => 'INV', 'type' => 'string', 'description' => 'Prefix nomor invoice'],
            ['group' => 'billing', 'key' => 'billing.billing_prefix', 'value' => 'BIL', 'type' => 'string', 'description' => 'Prefix nomor tagihan'],
            ['group' => 'billing', 'key' => 'billing.payment_prefix', 'value' => 'PAY', 'type' => 'string', 'description' => 'Prefix nomor pembayaran'],
            ['group' => 'billing', 'key' => 'billing.sequence_length', 'value' => '5', 'type' => 'integer', 'description' => 'Panjang nomor urut (zero-padded)'],

            // Upload
            ['group' => 'upload', 'key' => 'upload.max_file_size', 'value' => '5', 'type' => 'integer', 'description' => 'Maksimum ukuran file upload (MB)'],
            ['group' => 'upload', 'key' => 'upload.payment_proof_extensions', 'value' => '["jpg","jpeg","png","pdf"]', 'type' => 'json', 'description' => 'Ekstensi file bukti bayar yang diizinkan'],
            ['group' => 'upload', 'key' => 'upload.import_extensions', 'value' => '["xlsx","xls"]', 'type' => 'json', 'description' => 'Ekstensi file import yang diizinkan'],

            // General
            ['group' => 'general', 'key' => 'general.company_name', 'value' => 'PT Jasa Raharja', 'type' => 'string', 'description' => 'Nama perusahaan untuk invoice'],
            ['group' => 'general', 'key' => 'general.company_address', 'value' => 'Jl. HR Rasuna Said Kav. C-2 Kuningan, Jakarta Selatan 12920', 'type' => 'string', 'description' => 'Alamat perusahaan untuk invoice'],
            ['group' => 'general', 'key' => 'general.company_phone', 'value' => '(021) 5203454', 'type' => 'string', 'description' => 'Telepon perusahaan'],
            ['group' => 'general', 'key' => 'general.company_email', 'value' => 'info@jasaraharja.co.id', 'type' => 'string', 'description' => 'Email perusahaan'],
        ];

        foreach ($settings as $setting) {
            Setting::firstOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
