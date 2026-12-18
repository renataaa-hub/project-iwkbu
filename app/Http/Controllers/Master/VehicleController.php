<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreVehicleRequest;
use App\Http\Requests\Master\UpdateVehicleRequest;
use App\Models\Company;
use App\Models\Branch;
use App\Models\Tariff;
use App\Models\Vehicle;
use App\Models\VehicleType;
use App\Services\Master\VehicleService;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function __construct(
        protected VehicleService $vehicleService
    ) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            return $this->vehicleService->getDatatableData();
        }

        $companies = Company::active()->orderBy('name')->get();
        $vehicleTypes = VehicleType::active()->orderBy('name')->get();
        // Hanya ambil tarif yang aktif
        $tariffs = Tariff::with('vehicleType')->active()->orderBy('name')->get();
        $branches = Branch::active()->orderBy('name')->get();

        // Konteks drill-down dari Cabang / Perusahaan / Jenis Kendaraan
        $filterBranch = $request->filled('branch_id') ? Branch::find($request->integer('branch_id')) : null;
        $filterCompany = $request->filled('company_id') ? Company::find($request->integer('company_id')) : null;
        $filterVehicleType = $request->filled('vehicle_type_id') ? VehicleType::find($request->integer('vehicle_type_id')) : null;

        return view('master.vehicles.index', compact(
            'companies', 'vehicleTypes', 'tariffs', 'branches', 'filterBranch', 'filterCompany', 'filterVehicleType'
        ));
    }

    public function store(StoreVehicleRequest $request)
    {
        try {
            $this->vehicleService->createVehicle($request->validated());
            return redirect()->route('master.vehicles.index')->with('success', 'Kendaraan berhasil ditambahkan.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal menambahkan kendaraan: ' . $e->getMessage());
        }
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle)
    {
        try {
            $this->vehicleService->updateVehicle($vehicle->id, $request->validated());
            return redirect()->route('master.vehicles.index')->with('success', 'Kendaraan berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui kendaraan: ' . $e->getMessage());
        }
    }

    public function destroy(Vehicle $vehicle)
    {
        try {
            if ($vehicle->billingItems()->exists()) {
                return redirect()->back()->with('error', 'Gagal menghapus: Kendaraan ini sudah memiliki tagihan.');
            }

            $this->vehicleService->deleteVehicle($vehicle->id);
            return redirect()->route('master.vehicles.index')->with('success', 'Kendaraan berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus kendaraan: ' . $e->getMessage());
        }
    }
}
