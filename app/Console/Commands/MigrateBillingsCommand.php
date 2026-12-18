<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Company;
use App\Models\Vehicle;
use App\Models\Billing;
use App\Models\BillingItem;
use App\Enums\BillingStatus;
use App\Enums\CollectionVisitStatus;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MigrateBillingsCommand extends Command
{
    protected $signature = 'migrate:billings';
    protected $description = 'Migrate billings from vehicles based on LUNAS / BELUM LUNAS status';

    public function handle()
    {
        $this->info('Starting billing migration...');

        $companies = Company::with(['vehicles.tariff'])->get();
        $this->info('Found ' . $companies->count() . ' companies.');

        DB::beginTransaction();
        try {
            // Hapus tagihan hasil migrasi sebelumnya, kecuali yang sudah ditindaklanjuti:
            // sudah dicetak (punya kunjungan On Going / Selesai) atau sudah ada pembayaran.
            $protected = Billing::withTrashed()
                ->where(fn ($q) => $q->whereHas('collectionVisit')->orWhereHas('payments'))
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

            $bar = $this->output->createProgressBar($companies->count());
            $bar->start();

            foreach ($companies as $company) {
                if ($ongoingCompanyIds->has($company->id)) {
                    $bar->advance();
                    continue;
                }

                // Group by "YEAR-MONTH"
                $invoices = [];

                foreach ($company->vehicles as $vehicle) {
                    $tariffAmount = $vehicle->tariff ? $vehicle->tariff->amount : 0;
                    if ($tariffAmount <= 0) continue;

                    // Use expiry_date to determine the month/year of the transaction.
                    // Fallback to registration_date or current date if null.
                    $dateToUse = $vehicle->expiry_date ?? $vehicle->registration_date ?? now();
                    $year = (int) $dateToUse->format('Y');
                    $month = (int) $dateToUse->format('m');
                    $status = $vehicle->payment_status === 'LUNAS' ? 'PAID' : 'UNPAID';

                    $key = "{$year}-{$month}";

                    if (!isset($invoices[$key])) {
                        $invoices[$key] = [
                            'year' => $year,
                            'month' => $month,
                            'paid_amount' => 0,
                            'unpaid_amount' => 0,
                            'total_amount' => 0,
                            'items' => []
                        ];
                    }

                    $amount = 0;
                    if ($status === 'PAID') {
                        // Assuming LUNAS means they paid for 1 period (the tariff amount)
                        $amount = $tariffAmount;
                        $invoices[$key]['paid_amount'] += $amount;
                    } else {
                        // UNPAID means they missed N months
                        $months = $vehicle->arrears_months > 0 ? $vehicle->arrears_months : 1;
                        $amount = $months * $tariffAmount;
                        $invoices[$key]['unpaid_amount'] += $amount;
                    }

                    if ($amount > 0) {
                        $invoices[$key]['total_amount'] += $amount;
                        
                        if (isset($invoices[$key]['items'][$vehicle->id])) {
                            $invoices[$key]['items'][$vehicle->id]['tariff_amount'] += $amount;
                        } else {
                            $invoices[$key]['items'][$vehicle->id] = [
                                'vehicle_id' => $vehicle->id,
                                'plate_number' => $vehicle->plate_number,
                                'route' => $vehicle->route,
                                'tariff_amount' => $amount,
                                'status' => 'active'
                            ];
                        }
                    }
                }

                // Create Billings for this company
                foreach ($invoices as $key => $invoiceData) {
                    if ($invoiceData['total_amount'] <= 0) continue;

                    $billingNumber = 'INV-' . $invoiceData['year'] . sprintf('%02d', $invoiceData['month']) . '-' . str_pad($company->id, 4, '0', STR_PAD_LEFT);
                    if ($protectedNumbers->has($billingNumber)) continue;

                    $statusEnum = BillingStatus::PARTIAL->value;
                    if ($invoiceData['unpaid_amount'] == 0) {
                        $statusEnum = BillingStatus::PAID->value;
                    } elseif ($invoiceData['paid_amount'] == 0) {
                        $statusEnum = BillingStatus::UNPAID->value;
                    }

                    $billing = Billing::create([
                        'company_id' => $company->id,
                        'billing_number' => $billingNumber,
                        'total_amount' => $invoiceData['total_amount'],
                        'paid_amount' => $invoiceData['paid_amount'],
                        'outstanding_amount' => $invoiceData['unpaid_amount'],
                        'status' => $statusEnum,
                        'generated_by' => 1,
                        'generated_at' => now(),
                        'notes' => 'Migrasi Data Pembayaran',
                        'created_at' => Carbon::create($invoiceData['year'], $invoiceData['month'], 1, 0, 0, 0),
                        'updated_at' => Carbon::create($invoiceData['year'], $invoiceData['month'], 1, 0, 0, 0),
                    ]);

                    $billing->items()->createMany(array_values($invoiceData['items']));
                }

                $bar->advance();
            }

            $bar->finish();
            DB::commit();
            
            $this->newLine();
            $this->info('Migration completed successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('Migration failed: ' . $e->getMessage());
        }
    }
}

