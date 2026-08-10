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
            ->addColumn('vehicles_count', function (VehicleType $vehicleType) {
                return $vehicleType->vehicles_count ?? 0;
            })
            ->editColumn('is_active', function (VehicleType $vehicleType) {
                if ($vehicleType->is_active) {
                    return '<span class="badge bg-success">Aktif</span>';
                }
                return '<span class="badge bg-danger">Nonaktif</span>';
            })
            ->rawColumns(['action', 'is_active'])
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
