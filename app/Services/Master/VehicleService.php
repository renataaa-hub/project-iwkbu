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
        Log::info('Datatables Request URL:', ['url' => request()->fullUrl(), 'query' => request()->query()]);
        $query = $this->vehicleRepository->getDatatableQuery();

        // Filter dari drill-down Cabang / Perusahaan / Jenis Kendaraan
        foreach (['company_id', 'branch_id', 'vehicle_type_id'] as $column) {
            if (request()->filled($column)) {
                $query->where("vehicles.{$column}", request()->integer($column));
            }
        }

        if (request()->has('payment_status') && request('payment_status') != '') {
            $val = request('payment_status');
            Log::info("Applying filter payment_status = [{$val}]");
            $query->where('vehicles.payment_status', $val);
        }

        if (request()->has('vehicle_status') && request('vehicle_status') != '') {
            $val = request('vehicle_status');
            Log::info("Applying filter vehicle_status = [{$val}]");
            $query->where('vehicles.vehicle_status', $val);
        }

        return datatables()->eloquent($query)
            ->addIndexColumn()
            ->addColumn('vehicle_status', function (Vehicle $vehicle) {
                return $vehicle->vehicle_status ?? '-';
            })
            ->addColumn('company_name', function (Vehicle $vehicle) {
                return $vehicle->company?->name ?? '-';
            })
            ->addColumn('vehicle_type_name', function (Vehicle $vehicle) {
                return $vehicle->vehicleType?->name ?? '-';
            })
            ->addColumn('branch_counter', function (Vehicle $vehicle) {
                $branch = e($vehicle->branch?->name ?? '-');
                $counter = $vehicle->counter?->code;
                return $counter ? "{$branch}<br><small class=\"text-muted\">Loket {$counter}</small>" : $branch;
            })
            ->editColumn('registration_date', function (Vehicle $vehicle) {
                return $vehicle->registration_date ? $vehicle->registration_date->format('d/m/Y') : '-';
            })
            ->editColumn('expiry_date', function (Vehicle $vehicle) {
                return $vehicle->expiry_date ? $vehicle->expiry_date->format('d/m/Y') : '-';
            })
            ->addColumn('arrears_fine', function (Vehicle $vehicle) {
                $fine = $vehicle->arrears_months * ($vehicle->tariff->amount ?? 0);
                return 'Rp ' . number_format($fine, 0, ',', '.');
            })
            ->editColumn('payment_status', function (Vehicle $vehicle) {
                if ($vehicle->payment_status === 'LUNAS') {
                    return '<span class="badge bg-success">Lunas</span>';
                } elseif ($vehicle->payment_status === 'BELUM LUNAS') {
                    return '<span class="badge bg-danger">Belum Lunas</span>';
                }
                return $vehicle->payment_status ?? '-';
            })
            ->addColumn('action', function (Vehicle $vehicle) {
                return view('master.vehicles._action', compact('vehicle'))->render();
            })
            ->editColumn('is_active', function (Vehicle $vehicle) {
                if ($vehicle->is_active) {
                    return '<span class="badge bg-success">Aktif</span>';
                }
                return '<span class="badge bg-secondary">Nonaktif</span>';
            })
            ->rawColumns(['action', 'is_active', 'payment_status', 'branch_counter'])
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
