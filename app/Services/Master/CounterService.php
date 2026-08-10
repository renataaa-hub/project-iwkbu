<?php

namespace App\Services\Master;

use App\Models\Counter;
use App\Repositories\Contracts\CounterRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CounterService
{
    public function __construct(
        protected CounterRepositoryInterface $counterRepository
    ) {}

    public function getDatatableData()
    {
        $query = $this->counterRepository->getDatatableQuery();

        return datatables()->eloquent($query)
            ->addIndexColumn()
            ->addColumn('branch_name', function (Counter $counter) {
                return $counter->branch ? $counter->branch->name : '-';
            })
            ->addColumn('action', function (Counter $counter) {
                return view('master.counters._action', compact('counter'))->render();
            })
            ->addColumn('vehicles_count', function (Counter $counter) {
                return $counter->vehicles_count ?? 0;
            })
            ->editColumn('is_active', function (Counter $counter) {
                if ($counter->is_active) {
                    return '<span class="badge bg-success">Aktif</span>';
                }
                return '<span class="badge bg-danger">Nonaktif</span>';
            })
            ->rawColumns(['action', 'is_active'])
            ->make(true);
    }

    public function createCounter(array $data): Counter
    {
        DB::beginTransaction();
        try {
            $data['is_active'] = filter_var($data['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $counter = $this->counterRepository->create($data);
            
            DB::commit();
            return $counter;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating counter: ' . $e->getMessage());
            throw $e;
        }
    }

    public function updateCounter(int $id, array $data): Counter
    {
        DB::beginTransaction();
        try {
            $data['is_active'] = filter_var($data['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $counter = $this->counterRepository->update($id, $data);
            
            DB::commit();
            return $counter;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating counter: ' . $e->getMessage());
            throw $e;
        }
    }

    public function deleteCounter(int $id): bool
    {
        DB::beginTransaction();
        try {
            $result = $this->counterRepository->delete($id);
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting counter: ' . $e->getMessage());
            throw $e;
        }
    }
}
