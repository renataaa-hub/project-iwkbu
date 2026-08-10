<?php

namespace App\Services\Transaction;

use App\Enums\BillingStatus;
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

    public function getDatatableData()
    {
        $query = $this->billingRepository->getDatatableQuery();
        
        if (request()->has('status') && request('status') != '') {
            $query->where('billings.status', request('status'));
        }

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
                return match($billing->status) {
                    BillingStatus::UNPAID => '<span class="badge bg-danger">Belum Dibayar</span>',
                    BillingStatus::PARTIAL => '<span class="badge bg-warning">Bayar Sebagian</span>',
                    BillingStatus::PAID => '<span class="badge bg-success">Lunas</span>',
                    BillingStatus::CANCELLED => '<span class="badge bg-secondary">Dibatalkan</span>',
                };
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
            $year = $data['billing_year'];
            $month = $data['billing_month'];
            $vehicleIds = $data['vehicle_ids'];

            // Cek apakah sudah ada tagihan untuk perusahaan di periode yang sama
            $existing = $this->billingRepository->getModel()->where([
                'company_id' => $companyId,
                'billing_year' => $year,
                'billing_month' => $month,
            ])->where('status', '!=', BillingStatus::CANCELLED)->first();

            if ($existing) {
                throw new \Exception("Tagihan untuk perusahaan ini pada periode {$month}/{$year} sudah ada.");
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
                
                $amount = $vehicle->tariff->amount;
                $totalAmount += $amount;
                
                $items[] = [
                    'vehicle_id' => $vehicle->id,
                    'plate_number' => $vehicle->plate_number,
                    'route' => $vehicle->route,
                    'tariff_amount' => $amount,
                    'status' => 'active'
                ];
            }

            $billing = $this->billingRepository->create([
                'company_id' => $companyId,
                'billing_number' => $this->billingRepository->generateBillingNumber($year, $month),
                'billing_year' => $year,
                'billing_month' => $month,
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
