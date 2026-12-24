<?php

namespace App\Services\Master;

use App\Models\Tariff;
use App\Repositories\Contracts\TariffRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TariffService
{
    public function __construct(
        protected TariffRepositoryInterface $tariffRepository
    ) {}

    public function getDatatableData()
    {
        $query = $this->tariffRepository->getDatatableQuery();

        return datatables()->eloquent($query)
            ->addIndexColumn()
            ->addColumn('vehicle_type_name', function (Tariff $tariff) {
                return $tariff->vehicleType ? $tariff->vehicleType->name : '-';
            })
            ->editColumn('effective_date', function (Tariff $tariff) {
                return $tariff->effective_date?->format('d/m/Y') ?? '-';
            })
            ->editColumn('amount', function (Tariff $tariff) {
                return 'Rp ' . number_format($tariff->amount, 0, ',', '.');
            })
            ->addColumn('action', function (Tariff $tariff) {
                return view('master.tariffs._action', compact('tariff'))->render();
            })
            ->editColumn('is_active', function (Tariff $tariff) {
                if ($tariff->is_active) {
                    return '<span class="badge bg-success">Aktif</span>';
                }
                return '<span class="badge bg-danger">Nonaktif</span>';
            })
            ->rawColumns(['action', 'is_active'])
            ->make(true);
    }

    public function createTariff(array $data): Tariff
    {
        DB::beginTransaction();
        try {
            $data['is_active'] = filter_var($data['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
            // Replace non-numeric from amount if any
            if (isset($data['amount'])) {
                $data['amount'] = preg_replace('/[^0-9]/', '', $data['amount']);
            }

            $tariff = $this->tariffRepository->create($data);
            
            DB::commit();
            return $tariff;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating tariff: ' . $e->getMessage());
            throw $e;
        }
    }

    public function updateTariff(int $id, array $data): Tariff
    {
        DB::beginTransaction();
        try {
            $data['is_active'] = filter_var($data['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if (isset($data['amount'])) {
                $data['amount'] = preg_replace('/[^0-9]/', '', $data['amount']);
            }

            $tariff = $this->tariffRepository->update($id, $data);
            
            DB::commit();
            return $tariff;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating tariff: ' . $e->getMessage());
            throw $e;
        }
    }

    public function deleteTariff(int $id): bool
    {
        DB::beginTransaction();
        try {
            $result = $this->tariffRepository->delete($id);
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting tariff: ' . $e->getMessage());
            throw $e;
        }
    }
}
