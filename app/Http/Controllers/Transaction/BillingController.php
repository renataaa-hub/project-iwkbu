<?php

namespace App\Http\Controllers\Transaction;

use App\Enums\BillingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\StoreBillingRequest;
use App\Models\Billing;
use App\Models\Company;
use App\Models\Vehicle;
use App\Services\Transaction\BillingService;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function __construct(
        protected BillingService $billingService
    ) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            return $this->billingService->getDatatableData();
        }

        // Tidak ada lagi daftar "Semua Tagihan": arahkan ke Belum Lunas
        if (!in_array($request->query('status'), BillingService::LIST_STATUSES, true)) {
            $request->session()->reflash();

            return redirect()->route('transaction.billings.index', ['status' => BillingStatus::UNPAID->value]);
        }

        return view('transaction.billings.index', [
            'statusLabel' => 'Belum Lunas',
        ]);
    }

    public function create()
    {
        $companies = Company::active()->orderBy('name')->get();
        return view('transaction.billings.create', compact('companies'));
    }

    public function store(StoreBillingRequest $request)
    {
        try {
            $billing = $this->billingService->createBilling($request->validated());
            return redirect()->route('transaction.billings.show', $billing->id)
                ->with('success', 'Tagihan berhasil dibuat. Silakan periksa rincian tagihan.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal membuat tagihan: ' . $e->getMessage());
        }
    }

    public function show(Billing $billing)
    {
        $billing->load(['company', 'items.vehicle.vehicleType', 'generatedBy', 'payments', 'collectionVisit']);
        return view('transaction.billings.show', compact('billing'));
    }

    public function destroy(Billing $billing)
    {
        // Cancel billing instead of deleting
        try {
            $this->billingService->cancelBilling($billing->id);
            return redirect()->route('transaction.billings.index')->with('success', 'Tagihan berhasil dibatalkan.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal membatalkan tagihan: ' . $e->getMessage());
        }
    }

    // Ajax endpoint to get vehicles for a company
    public function getVehicles(Request $request)
    {
        $companyId = $request->query('company_id');
        if (!$companyId) {
            return response()->json([]);
        }

        // Hanya kendaraan yang belum lunas (akhir berlaku sudah lewat) yang bisa ditagih
        $vehicles = Vehicle::with('tariff')
            ->active()
            ->unpaid()
            ->where('company_id', $companyId)
            ->orderBy('plate_number')
            ->get()
            ->map(function ($vehicle) {
                // Bulan menunggak dihitung dari akhir masa berlaku (sama dengan dashboard), minimal 1 bulan
                $months = max(1, Vehicle::monthsOverdue($vehicle->expiry_date));
                $amount = $months * ($vehicle->tariff ? $vehicle->tariff->amount : 0);
                
                return [
                    'id' => $vehicle->id,
                    'plate_number' => $vehicle->plate_number,
                    'route' => $vehicle->route ?? '-',
                    'arrears_months' => $months,
                    'tariff_amount' => $amount,
                    'tariff_amount_formatted' => $amount > 0 ? 'Rp ' . number_format($amount, 0, ',', '.') : 'Belum diatur'
                ];
            });

        return response()->json($vehicles);
    }
}
