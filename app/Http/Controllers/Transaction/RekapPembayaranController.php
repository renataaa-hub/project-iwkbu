<?php

namespace App\Http\Controllers\Transaction;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\StoreRekapPembayaranRequest;
use App\Models\Company;
use App\Models\Vehicle;
use App\Models\VehicleType;
use App\Services\Transaction\RekapPembayaranService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RekapPembayaranController extends Controller
{
    public function __construct(
        protected RekapPembayaranService $rekapService
    ) {}

    /**
     * Level 1 — Daftar semua perusahaan dengan summary tunggakan.
     */
    public function index(Request $request)
    {
        Gate::authorize('rekap-pembayaran.view');

        $companies = $this->rekapService->getCompanies();

        return view('transaction.rekap-pembayaran.index', compact('companies'));
    }

    /**
     * Level 2 — Tipe kendaraan per perusahaan yang punya tunggakan.
     */
    public function vehicles(Request $request, Company $company)
    {
        Gate::authorize('rekap-pembayaran.view');

        $vehicleTypes = $this->rekapService->getVehicleTypesByCompany($company->id);

        return view('transaction.rekap-pembayaran.vehicles', compact('company', 'vehicleTypes'));
    }

    /**
     * Level 3 — Daftar kendaraan belum bayar per company + vehicle type.
     */
    public function vehicleList(Request $request, Company $company, VehicleType $vehicleType)
    {
        Gate::authorize('rekap-pembayaran.view');

        $vehicles = $this->rekapService->getUnpaidVehicles($company->id, $vehicleType->id);

        return view('transaction.rekap-pembayaran.vehicle-list', compact('company', 'vehicleType', 'vehicles'));
    }

    /**
     * POST — Simpan rekap pembayaran per kendaraan.
     */
    public function store(StoreRekapPembayaranRequest $request)
    {
        try {
            $vehiclePayment = $this->rekapService->recordPayment($request->validated());

            $vehicle  = $vehiclePayment->vehicle;
            $company  = $vehicle->company;
            $vtypeId  = $vehicle->vehicle_type_id;

            return redirect()
                ->route('transaction.rekap-pembayaran.vehicle-list', [$company->id, $vtypeId])
                ->with('success', "Pembayaran kendaraan {$vehicle->plate_number} berhasil dicatat.");
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Gagal menyimpan pembayaran: ' . $e->getMessage());
        }
    }

    /**
     * GET — Riwayat pembayaran sebuah kendaraan (JSON untuk modal).
     */
    public function history(Vehicle $vehicle)
    {
        Gate::authorize('rekap-pembayaran.view');

        $history = $this->rekapService->getPaymentHistory($vehicle->id);

        if (request()->expectsJson()) {
            return response()->json([
                'vehicle'  => [
                    'id'           => $vehicle->id,
                    'plate_number' => $vehicle->plate_number,
                    'route'        => $vehicle->route,
                ],
                'payments' => $history->map(fn ($p) => [
                    'id'           => $p->id,
                    'payment_date' => $p->payment_date?->format('d/m/Y'),
                    'amount'       => $p->formatted_amount,
                    'proof_url'    => $p->proof_url,
                    'notes'        => $p->notes,
                    'created_by'   => $p->createdBy?->name ?? '-',
                    'created_at'   => $p->created_at?->format('d/m/Y H:i'),
                ]),
            ]);
        }

        return redirect()->route('transaction.rekap-pembayaran.index');
    }
}
