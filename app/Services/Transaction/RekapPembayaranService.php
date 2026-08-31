<?php

namespace App\Services\Transaction;

use App\Enums\BillingStatus;
use App\Enums\PaymentStatus;
use App\Models\Billing;
use App\Models\Company;
use App\Models\Vehicle;
use App\Models\VehiclePayment;
use App\Models\VehicleType;
use App\Repositories\Contracts\VehiclePaymentRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RekapPembayaranService
{
    public function __construct(
        protected VehiclePaymentRepositoryInterface $vehiclePaymentRepository
    ) {}

    // =========================================================
    // LEVEL 1: DAFTAR PERUSAHAAN
    // =========================================================

    /**
     * Ambil semua perusahaan beserta summary tunggakan kendaraan.
     * Kendaraan dianggap belum bayar jika:
     * - arrears_months > 0, ATAU
     * - payment_status != null dan != 'lunas'/'paid', ATAU
     * - punya billing yang masih UNPAID/PARTIAL
     */
    public function getCompanies()
    {
        return Company::withCount([
            'vehicles as total_vehicles',
            'vehicles as unpaid_vehicles' => function ($q) {
                $q->where(function ($inner) {
                    $inner->where('arrears_months', '>', 0)
                        ->orWhereHas('billingItems', function ($bq) {
                            $bq->whereHas('billing', function ($billQ) {
                                $billQ->whereIn('status', [
                                    BillingStatus::UNPAID->value,
                                    BillingStatus::PARTIAL->value,
                                ]);
                            });
                        });
                });
            },
        ])
        ->withSum([
            'vehicles as total_arrears_months' => function ($q) {
                $q->where('arrears_months', '>', 0);
            },
        ], 'arrears_months')
        ->orderBy('name')
        ->get();
    }

    // =========================================================
    // LEVEL 2: TIPE KENDARAAN PER PERUSAHAAN
    // =========================================================

    /**
     * Ambil tipe kendaraan milik perusahaan yang punya kendaraan belum bayar.
     */
    public function getVehicleTypesByCompany(int $companyId)
    {
        // Ambil vehicle_type_id yang relevan
        $vehicleTypeIds = Vehicle::where('company_id', $companyId)
            ->where(function ($q) {
                $q->where('arrears_months', '>', 0)
                    ->orWhereHas('billingItems', function ($bq) {
                        $bq->whereHas('billing', function ($billQ) {
                            $billQ->whereIn('status', [
                                BillingStatus::UNPAID->value,
                                BillingStatus::PARTIAL->value,
                            ]);
                        });
                    });
            })
            ->pluck('vehicle_type_id')
            ->unique()
            ->values();

        return VehicleType::whereIn('id', $vehicleTypeIds)
            ->withCount([
                'vehicles as unpaid_count' => function ($q) use ($companyId) {
                    $q->where('company_id', $companyId)
                        ->where(function ($inner) {
                            $inner->where('arrears_months', '>', 0)
                                ->orWhereHas('billingItems', function ($bq) {
                                    $bq->whereHas('billing', function ($billQ) {
                                        $billQ->whereIn('status', [
                                            BillingStatus::UNPAID->value,
                                            BillingStatus::PARTIAL->value,
                                        ]);
                                    });
                                });
                        });
                },
            ])
            ->withSum([
                'vehicles as total_arrears' => function ($q) use ($companyId) {
                    $q->where('company_id', $companyId)
                        ->where('arrears_months', '>', 0);
                },
            ], 'arrears_months')
            ->orderBy('name')
            ->get();
    }

    // =========================================================
    // LEVEL 3: DAFTAR KENDARAAN BELUM BAYAR
    // =========================================================

    /**
     * Ambil kendaraan belum bayar untuk perusahaan & tipe kendaraan tertentu.
     */
    public function getUnpaidVehicles(int $companyId, int $vehicleTypeId)
    {
        return Vehicle::with([
            'tariff:id,name,amount',
            'counter:id,name',
            'vehiclePayments' => function ($q) {
                $q->orderByDesc('payment_date')->limit(1);
            },
        ])
        ->where('company_id', $companyId)
        ->where('vehicle_type_id', $vehicleTypeId)
        ->where(function ($q) {
            $q->where('arrears_months', '>', 0)
                ->orWhereHas('billingItems', function ($bq) {
                    $bq->whereHas('billing', function ($billQ) {
                        $billQ->whereIn('status', [
                            BillingStatus::UNPAID->value,
                            BillingStatus::PARTIAL->value,
                        ]);
                    });
                });
        })
        ->orderBy('plate_number')
        ->get();
    }

    // =========================================================
    // RECORD PAYMENT
    // =========================================================

    /**
     * Simpan rekap pembayaran per kendaraan dan update status kendaraan.
     *
     * @param  array{
     *   vehicle_id: int,
     *   payment_date: string,
     *   proof_file: \Illuminate\Http\UploadedFile,
     *   amount: float|null,
     *   notes: string|null
     * } $data
     */
    public function recordPayment(array $data): VehiclePayment
    {
        DB::beginTransaction();
        try {
            $vehicle = Vehicle::findOrFail($data['vehicle_id']);

            // Upload bukti foto
            $proofPath = $data['proof_file']->store('rekap-pembayaran', 'public');

            // Cari billing aktif (UNPAID/PARTIAL) milik perusahaan kendaraan ini
            $activeBilling = Billing::where('company_id', $vehicle->company_id)
                ->whereIn('status', [BillingStatus::UNPAID, BillingStatus::PARTIAL])
                ->latest()
                ->first();

            // Simpan rekap pembayaran
            $vehiclePayment = $this->vehiclePaymentRepository->create([
                'vehicle_id'   => $vehicle->id,
                'billing_id'   => $activeBilling?->id,
                'payment_date' => $data['payment_date'],
                'proof_file'   => $proofPath,
                'amount'       => $data['amount'] ?? null,
                'notes'        => $data['notes'] ?? null,
                'created_by'   => auth()->id(),
            ]);

            // Update status kendaraan: hapus tunggakan
            $vehicle->update([
                'arrears_months' => 0,
                'payment_status' => 'lunas',
            ]);

            // Jika ada billing aktif, update paid_amount dan status billing
            if ($activeBilling && $data['amount']) {
                $newPaid = $activeBilling->paid_amount + $data['amount'];
                $newOutstanding = max(0, $activeBilling->outstanding_amount - $data['amount']);

                $newStatus = BillingStatus::PARTIAL;
                if ($newOutstanding <= 0) {
                    $newStatus = BillingStatus::PAID;
                }

                $activeBilling->update([
                    'paid_amount'        => $newPaid,
                    'outstanding_amount' => $newOutstanding,
                    'status'             => $newStatus,
                ]);
            }

            DB::commit();
            return $vehiclePayment;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error recording vehicle payment: ' . $e->getMessage());
            throw $e;
        }
    }

    // =========================================================
    // HISTORY
    // =========================================================

    /**
     * Ambil riwayat pembayaran sebuah kendaraan.
     */
    public function getPaymentHistory(int $vehicleId)
    {
        return $this->vehiclePaymentRepository->getByVehicleId($vehicleId);
    }
}
