<?php

namespace App\Services\Transaction;

use App\Enums\BillingStatus;
use App\Enums\PaymentStatus;
use App\Models\Billing;
use App\Models\Vehicle;
use App\Repositories\Contracts\BillingRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BillingService
{
    public function __construct(
        protected BillingRepositoryInterface $billingRepository
    ) {}

    // Menu Tagihan hanya punya satu daftar, Belum Lunas: tagihan yang dibayar sebagian ikut di dalamnya
    public const LIST_STATUSES = [BillingStatus::UNPAID->value];

    public function getDatatableData()
    {
        $query = $this->billingRepository->getDatatableQuery();
        
        // Daftar Belum Lunas: belum dibayar maupun dibayar sebagian; yang sudah dicetak pindah ke On Going / Data Selesai
        $query->whereIn('billings.status', [BillingStatus::UNPAID->value, BillingStatus::PARTIAL->value])
            ->whereDoesntHave('collectionVisit');

        return datatables()->eloquent($query)
            ->addIndexColumn()
            ->addColumn('period', function (Billing $billing) {
                return $billing->period_label;
            })
            ->editColumn('total_amount', function (Billing $billing) {
                return $billing->formatted_total;
            })
            ->editColumn('outstanding_amount', function (Billing $billing) {
                return $billing->formatted_outstanding;
            })
            ->editColumn('status', function (Billing $billing) {
                $badge = match($billing->status) {
                    BillingStatus::UNPAID => '<span class="badge bg-danger">Belum Bayar</span>',
                    // dibayar sebagian tetap dianggap belum bayar di daftar; sisa tagihan terlihat di kolom Sisa
                    BillingStatus::PARTIAL => '<span class="badge bg-danger">Belum Bayar</span>',
                    BillingStatus::PAID => '<span class="badge bg-success">Lunas</span>',
                    BillingStatus::CANCELLED => '<span class="badge bg-secondary">Dibatalkan</span>',
                };

                if ($visit = $billing->collectionVisit) {
                    $badge .= ' <span class="badge bg-' . $visit->status->badge() . '">Kunjungan: ' . $visit->status->label() . '</span>';
                }

                return $badge;
            })
            ->addColumn('action', function (Billing $billing) {
                return view('transaction.billings._action', compact('billing'))->render();
            })
            ->rawColumns(['action', 'status'])
            ->make(true);
    }

    public function createBilling(array $data): Billing
    {
        DB::beginTransaction();
        try {
            $companyId = $data['company_id'];
            $vehicleIds = $data['vehicle_ids'];

            // Cek apakah perusahaan masih memiliki tagihan yang belum lunas
            $existing = $this->billingRepository->getModel()->where([
                'company_id' => $companyId,
            ])->whereIn('status', [BillingStatus::UNPAID, BillingStatus::PARTIAL])->first();

            if ($existing) {
                throw new \Exception("Perusahaan ini masih memiliki tagihan yang belum lunas (No. {$existing->billing_number}). Harap selesaikan atau batalkan tagihan sebelumnya terlebih dahulu.");
            }

            // Dapatkan data kendaraan beserta tarif
            $vehicles = Vehicle::with('tariff')->whereIn('id', $vehicleIds)->get();
            
            if ($vehicles->isEmpty()) {
                throw new \Exception("Tidak ada kendaraan yang dipilih.");
            }

            $totalAmount = 0;
            $items = [];

            foreach ($vehicles as $vehicle) {
                if (!$vehicle->tariff) {
                    throw new \Exception("Kendaraan {$vehicle->plate_number} tidak memiliki tarif aktif.");
                }
                
                // Sama dengan pratinjau di form & tagihan otomatis: bulan menunggak x tarif (minimal 1 bulan)
                $months = max(1, \App\Models\Vehicle::monthsOverdue($vehicle->expiry_date));
                $amount = $months * $vehicle->tariff->amount;
                $totalAmount += $amount;
                
                $items[] = [
                    'vehicle_id' => $vehicle->id,
                    'plate_number' => $vehicle->plate_number,
                    'route' => $vehicle->route,
                    'tariff_amount' => $amount,
                    'status' => 'active'
                ];
            }

            $now = now();
            $billing = $this->billingRepository->create([
                'company_id' => $companyId,
                'billing_number' => $this->billingRepository->generateBillingNumber(intval($now->format('Y')), intval($now->format('m'))),
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'outstanding_amount' => $totalAmount,
                'status' => BillingStatus::UNPAID,
                'generated_by' => auth()->id(),
                'generated_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);

            // Insert items
            $billing->items()->createMany($items);
            
            DB::commit();
            return $billing;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating billing: ' . $e->getMessage());
            throw $e;
        }
    }

    public function cancelBilling(int $id): bool
    {
        DB::beginTransaction();
        try {
            $billing = $this->billingRepository->find($id);
            
            if ($billing->status === BillingStatus::PAID) {
                throw new \Exception("Tagihan yang sudah lunas tidak dapat dibatalkan.");
            }
            if ($billing->collectionVisit()->exists()) {
                throw new \Exception("Tagihan yang sudah dicetak dan masuk proses kunjungan penagihan tidak dapat dibatalkan.");
            }
            if ($billing->payments()->where('status', PaymentStatus::PENDING)->exists()) {
                throw new \Exception("Tagihan yang masih memiliki pembayaran menunggu verifikasi tidak dapat dibatalkan. Verifikasi atau tolak pembayaran tersebut terlebih dahulu.");
            }
            if ($billing->paid_amount > 0) {
                throw new \Exception("Tagihan yang memiliki riwayat pembayaran tidak dapat dibatalkan. Silakan refund pembayaran terlebih dahulu.");
            }

            $result = $this->billingRepository->update($id, [
                'status' => BillingStatus::CANCELLED
            ]);
            
            DB::commit();
            return (bool) $result;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error cancelling billing: ' . $e->getMessage());
            throw $e;
        }
    }
}
