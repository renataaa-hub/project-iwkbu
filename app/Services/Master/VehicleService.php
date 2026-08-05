<?php

namespace App\Services\Master;

use App\Models\Vehicle;
use App\Repositories\Contracts\VehicleRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class VehicleService
{
    public function __construct(
        protected VehicleRepositoryInterface $vehicleRepository
    ) {}

    public function getDatatableData()
    {
        $query = $this->vehicleRepository->getDatatableQuery();

        return datatables()->eloquent($query)
            ->addIndexColumn()
            ->addColumn('company_name', function (Vehicle $vehicle) {
                return $vehicle->company ? $vehicle->company->name : '-';
            })
            ->addColumn('vehicle_type_name', function (Vehicle $vehicle) {
                return $vehicle->vehicleType ? $vehicle->vehicleType->name : '-';
            })
            ->addColumn('branch_counter', function (Vehicle $vehicle) {
                $counter = $vehicle->counter;
                if (!$counter) return '-';
                return $counter->branch->name . ' - ' . $counter->name;
            })
            ->addColumn('action', function (Vehicle $vehicle) {
                return view('master.vehicles._action', compact('vehicle'))->render();
            })
            ->editColumn('is_active', function (Vehicle $vehicle) {
                if ($vehicle->is_active) {
                    return '<span class="badge bg-success">Aktif</span>';
                }
                return '<span class="badge bg-danger">Nonaktif</span>';
            })
            ->rawColumns(['action', 'is_active'])
            ->make(true);
    }

    public function createVehicle(array $data): Vehicle
    {
        DB::beginTransaction();
        try {
            $data['is_active'] = filter_var($data['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
            
            // Format plate number to uppercase and remove trailing/leading spaces
            if (isset($data['plate_number'])) {
                $data['plate_number'] = strtoupper(trim($data['plate_number']));
            }

            $vehicle = $this->vehicleRepository->create($data);
            
            DB::commit();
            return $vehicle;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating vehicle: ' . $e->getMessage());
            throw $e;
        }
    }

    public function updateVehicle(int $id, array $data): Vehicle
    {
        DB::beginTransaction();
        try {
            $data['is_active'] = filter_var($data['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
            
            if (isset($data['plate_number'])) {
                $data['plate_number'] = strtoupper(trim($data['plate_number']));
            }

            $vehicle = $this->vehicleRepository->update($id, $data);
            
            DB::commit();
            return $vehicle;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating vehicle: ' . $e->getMessage());
            throw $e;
        }
    }

    public function deleteVehicle(int $id): bool
    {
        DB::beginTransaction();
        try {
            $result = $this->vehicleRepository->delete($id);
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting vehicle: ' . $e->getMessage());
            throw $e;
        }
    }
}
