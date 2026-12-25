<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Company;
use App\Models\Vehicle;
use App\Models\Billing;
use App\Models\User;
use App\Enums\UserRole;
use App\Models\BillingItem;
use App\Enums\BillingStatus;
use App\Enums\CollectionVisitStatus;
use Illuminate\Support\Facades\DB;

class MigrateBillingsCommand extends Command
{
    protected $signature = 'migrate:billings';
    protected $description = 'Buat ulang tagihan: satu tagihan per perusahaan berisi kendaraan yang belum lunas (akhir berlaku sudah lewat)';

    public function handle()
    {
        $this->info('Starting billing migration...');

        $companies = Company::with(['vehicles.tariff'])->get();
        $this->info('Found ' . $companies->count() . ' companies.');

        DB::beginTransaction();
        try {
            // Hapus tagihan hasil migrasi sebelumnya, kecuali yang sudah ditindaklanjuti:
            // sudah dicetak (kunjungan On Going / Selesai, invoice) atau sudah ada pembayaran / rekap pembayaran.
            $protected = Billing::withTrashed()
                ->where(fn ($q) => $q->whereHas('collectionVisit')
                    ->orWhereHas('payments')
                    ->orWhereHas('invoice')
                    ->orWhereIn('id', DB::table('vehicle_payments')->whereNotNull('billing_id')->select('billing_id')))
                ->get(['id', 'company_id', 'billing_number']);

            $removable = Billing::withTrashed()->whereNotIn('id', $protected->pluck('id'))->pluck('id');
            BillingItem::withTrashed()->whereIn('billing_id', $removable)->forceDelete();
            Billing::withTrashed()->whereIn('id', $removable)->forceDelete();

            $protectedNumbers = $protected->pluck('billing_number')->flip();

            // Perusahaan yang tagihannya sedang On Going tidak dibuatkan tagihan baru
            // agar tidak muncul lagi di daftar Belum Lunas.
            $ongoingCompanyIds = Billing::whereHas('collectionVisit', fn ($q) => $q->where('status', CollectionVisitStatus::ONGOING))
                ->pluck('company_id')
                ->flip();

            // Perusahaan yang masih punya tagihan aktif yang sudah ditindaklanjuti (ada pembayaran)
            // juga dilewati, supaya tidak ada dua tagihan aktif untuk satu perusahaan.
            $activeProtectedCompanyIds = Billing::whereIn('id', $protected->pluck('id'))
                ->whereIn('status', [BillingStatus::UNPAID, BillingStatus::PARTIAL])
                ->pluck('company_id')
                ->flip();

            $bar = $this->output->createProgressBar($companies->count());
            $bar->start();

            $created = 0;
            $skippedProtected = 0;
            $periodCode = now()->format('Ym');

            // Penerbit tagihan otomatis: pengguna yang menjalankan (jika ada), atau Super Admin pertama.
            // Tidak memakai ID tetap, supaya tagihan tetap terbentuk walau akun ber-ID 1 sudah tidak ada.
            $generatedBy = auth()->id()
                ?? User::role(UserRole::SUPER_ADMIN->value)->orderBy('id')->value('id');

            foreach ($companies as $company) {
                if ($ongoingCompanyIds->has($company->id) || $activeProtectedCompanyIds->has($company->id)) {
                    $skippedProtected++;
                    $bar->advance();
                    continue;
                }

                // Hanya kendaraan aktif yang belum lunas (masa berlaku sudah lewat) yang ditagih.
                // Kendaraan lunas tidak masuk tagihan sama sekali.
                $items = [];
                $total = 0;

                foreach ($company->vehicles as $vehicle) {
                    if (!$vehicle->is_active || $vehicle->isPaidOff()) continue;

                    $tariffAmount = $vehicle->tariff ? (float) $vehicle->tariff->amount : 0;
                    if ($tariffAmount <= 0) continue;

                    $months = $vehicle->arrears_months > 0 ? $vehicle->arrears_months : 1;
                    $amount = $months * $tariffAmount;
                    $total += $amount;

                    $items[] = [
                        'vehicle_id' => $vehicle->id,
                        'plate_number' => $vehicle->plate_number,
                        'route' => $vehicle->route,
                        'tariff_amount' => $amount,
                        'status' => 'active',
                    ];
                }

                if ($total <= 0) {
                    $bar->advance();
                    continue;
                }

                // Satu tagihan aktif per perusahaan (sesuai aturan createBilling)
                $billingNumber = 'INV-' . $periodCode . '-' . str_pad($company->id, 4, '0', STR_PAD_LEFT);
                if ($protectedNumbers->has($billingNumber)) {
                    $billingNumber .= '-' . now()->format('dHis');
                }

                $billing = Billing::create([
                    'company_id' => $company->id,
                    'billing_number' => $billingNumber,
                    'total_amount' => $total,
                    'paid_amount' => 0,
                    'outstanding_amount' => $total,
                    'status' => BillingStatus::UNPAID->value,
                    'generated_by' => $generatedBy,
                    'generated_at' => now(),
                    'notes' => 'Migrasi Data Pembayaran',
                ]);

                $billing->items()->createMany($items);
                $created++;

                $bar->advance();
            }

            $bar->finish();
            DB::commit();
            
            $this->newLine();
            $this->info("Selesai. {$created} tagihan dibuat (hanya kendaraan yang belum lunas), {$skippedProtected} perusahaan dilewati karena tagihannya sedang diproses.");

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('Migration failed: ' . $e->getMessage());
        }
    }
}

