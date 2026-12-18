<?php

namespace App\Services\Master;

use App\Models\VehicleType;
use App\Repositories\Contracts\VehicleTypeRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class VehicleTypeService
{
    public function __construct(
        protected VehicleTypeRepositoryInterface $vehicleTypeRepository
    ) {}

    public function getDatatableData()
    {
        $query = $this->vehicleTypeRepository->getDatatableQuery();

        return datatables()->eloquent($query)
            ->addIndexColumn()
            ->addColumn('action', function (VehicleType $vehicleType) {
                return view('master.vehicle-types._action', compact('vehicleType'))->render();
            })
            ->editColumn('name', function (VehicleType $vehicleType) {
                return '<a href="' . route('master.vehicles.index', ['vehicle_type_id' => $vehicleType->id]) . '" class="fw-semibold">' . e($vehicleType->name) . '</a>';
            })
            ->addColumn('vehicles_count', function (VehicleType $vehicleType) {
                return '<a href="' . route('master.vehicles.index', ['vehicle_type_id' => $vehicleType->id]) . '">' . number_format($vehicleType->vehicles_count ?? 0, 0, ',', '.') . '</a>';
            })
            ->editColumn('is_active', function (VehicleType $vehicleType) {
                if ($vehicleType->is_active) {
                    return '<span class="badge bg-success">Aktif</span>';
                }
                return '<span class="badge bg-danger">Nonaktif</span>';
            })
            ->rawColumns(['action', 'is_active', 'name', 'vehicles_count'])
            ->make(true);
    }

    public function createVehicleType(array $data): VehicleType
    {
        DB::beginTransaction();
        try {
            $data['is_active'] = filter_var($data['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $vehicleType = $this->vehicleTypeRepository->create($data);
            
            DB::commit();
            return $vehicleType;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating vehicle type: ' . $e->getMessage());
            throw $e;
        }
    }

    public function updateVehicleType(int $id, array $data): VehicleType
    {
        DB::beginTransaction();
        try {
            $data['is_active'] = filter_var($data['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $vehicleType = $this->vehicleTypeRepository->update($id, $data);
            
            DB::commit();
            return $vehicleType;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating vehicle type: ' . $e->getMessage());
            throw $e;
        }
    }

    public function deleteVehicleType(int $id): bool
    {
        DB::beginTransaction();
        try {
            $result = $this->vehicleTypeRepository->delete($id);
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting vehicle type: ' . $e->getMessage());
            throw $e;
        }
    }
}
