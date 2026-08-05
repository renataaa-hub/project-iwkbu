<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreVehicleTypeRequest;
use App\Http\Requests\Master\UpdateVehicleTypeRequest;
use App\Models\VehicleType;
use App\Services\Master\VehicleTypeService;
use Illuminate\Http\Request;

class VehicleTypeController extends Controller
{
    public function __construct(
        protected VehicleTypeService $vehicleTypeService
    ) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            return $this->vehicleTypeService->getDatatableData();
        }

        return view('master.vehicle-types.index');
    }

    public function store(StoreVehicleTypeRequest $request)
    {
        try {
            $this->vehicleTypeService->createVehicleType($request->validated());
            return redirect()->route('master.vehicle-types.index')->with('success', 'Jenis Kendaraan berhasil ditambahkan.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal menambahkan jenis kendaraan: ' . $e->getMessage());
        }
    }

    public function update(UpdateVehicleTypeRequest $request, VehicleType $vehicleType)
    {
        try {
            $this->vehicleTypeService->updateVehicleType($vehicleType->id, $request->validated());
            return redirect()->route('master.vehicle-types.index')->with('success', 'Jenis Kendaraan berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui jenis kendaraan: ' . $e->getMessage());
        }
    }

    public function destroy(VehicleType $vehicleType)
    {
        try {
            if ($vehicleType->vehicles()->exists()) {
                return redirect()->back()->with('error', 'Gagal menghapus: Jenis kendaraan ini masih digunakan oleh data kendaraan.');
            }
            if ($vehicleType->tariffs()->exists()) {
                return redirect()->back()->with('error', 'Gagal menghapus: Jenis kendaraan ini memiliki data tarif.');
            }

            $this->vehicleTypeService->deleteVehicleType($vehicleType->id);
            return redirect()->route('master.vehicle-types.index')->with('success', 'Jenis Kendaraan berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus jenis kendaraan: ' . $e->getMessage());
        }
    }
}
