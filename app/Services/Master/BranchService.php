<?php

namespace App\Services\Master;

use App\Models\Branch;
use App\Repositories\Contracts\BranchRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BranchService
{
    public function __construct(
        protected BranchRepositoryInterface $branchRepository
    ) {}

    /**
     * Get datatable data using DataTables library (yajra/laravel-datatables)
     */
    public function getDatatableData()
    {
        $query = $this->branchRepository->getDatatableQuery();

        return datatables()->eloquent($query)
            ->addIndexColumn()
            ->addColumn('action', function (Branch $branch) {
                return view('master.branches._action', compact('branch'))->render();
            })
            // Drill-down: Cabang → Perusahaan → Kendaraan
            ->editColumn('name', function (Branch $branch) {
                return '<a href="' . route('master.companies.index', ['branch_id' => $branch->id]) . '" class="fw-semibold">' . e($branch->name) . '</a>';
            })
            ->addColumn('companies_count', function (Branch $branch) {
                return '<a href="' . route('master.companies.index', ['branch_id' => $branch->id]) . '">' . number_format($branch->companies_count ?? 0, 0, ',', '.') . '</a>';
            })
            ->addColumn('vehicles_count', function (Branch $branch) {
                return '<a href="' . route('master.vehicles.index', ['branch_id' => $branch->id]) . '">' . number_format($branch->vehicles_count ?? 0, 0, ',', '.') . '</a>';
            })
            ->editColumn('is_active', function (Branch $branch) {
                if ($branch->is_active) {
                    return '<span class="badge bg-success">Aktif</span>';
                }
                return '<span class="badge bg-danger">Nonaktif</span>';
            })
            ->rawColumns(['action', 'is_active', 'name', 'companies_count', 'vehicles_count'])
            ->make(true);
    }

    /**
     * Create a new branch
     */
    public function createBranch(array $data): Branch
    {
        DB::beginTransaction();
        try {
            if (!isset($data['is_active'])) {
                $data['is_active'] = false;
            } else {
                $data['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
            }

            $branch = $this->branchRepository->create($data);
            
            DB::commit();
            return $branch;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating branch: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update an existing branch
     */
    public function updateBranch(int $id, array $data): Branch
    {
        DB::beginTransaction();
        try {
            if (!isset($data['is_active'])) {
                $data['is_active'] = false;
            } else {
                $data['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
            }

            $branch = $this->branchRepository->update($id, $data);
            
            DB::commit();
            return $branch;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating branch: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Delete a branch
     */
    public function deleteBranch(int $id): bool
    {
        DB::beginTransaction();
        try {
            $result = $this->branchRepository->delete($id);
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting branch: ' . $e->getMessage());
            throw $e;
        }
    }
}
