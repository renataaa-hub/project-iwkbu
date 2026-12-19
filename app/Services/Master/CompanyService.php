<?php

namespace App\Services\Master;

use App\Models\Company;
use App\Repositories\Contracts\CompanyRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CompanyService
{
    public function __construct(
        protected CompanyRepositoryInterface $companyRepository
    ) {}

    public function getDatatableData()
    {
        $branchId = request()->integer('branch_id') ?: null;
        $query = $this->companyRepository->getDatatableQuery($branchId);
        $vehiclesUrl = fn (Company $company) => route('master.vehicles.index', array_filter([
            'company_id' => $company->id,
            'branch_id' => $branchId,
        ]));

        return datatables()->eloquent($query)
            ->orderColumn('vehicles_count', function ($query, $order) {
                $query->orderBy('vehicles_count', $order);
            })
            ->addIndexColumn()
            ->addColumn('action', function (Company $company) {
                return view('master.companies._action', compact('company'))->render();
            })
            ->editColumn('name', function (Company $company) use ($vehiclesUrl) {
                return '<a href="' . $vehiclesUrl($company) . '" class="fw-semibold">' . e($company->name) . '</a>';
            })
            ->addColumn('vehicles_count', function (Company $company) use ($vehiclesUrl) {
                return '<a href="' . $vehiclesUrl($company) . '">' . number_format($company->vehicles_count ?? 0, 0, ',', '.') . '</a>';
            })
            ->editColumn('is_active', function (Company $company) {
                if ($company->is_active) {
                    return '<span class="badge bg-success">Aktif</span>';
                }
                return '<span class="badge bg-danger">Nonaktif</span>';
            })
            ->rawColumns(['action', 'is_active', 'name', 'vehicles_count'])
            ->make(true);
    }

    public function createCompany(array $data): Company
    {
        DB::beginTransaction();
        try {
            $data['is_active'] = filter_var($data['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $company = $this->companyRepository->create($data);
            
            DB::commit();
            return $company;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating company: ' . $e->getMessage());
            throw $e;
        }
    }

    public function updateCompany(int $id, array $data): Company
    {
        DB::beginTransaction();
        try {
            $data['is_active'] = filter_var($data['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $company = $this->companyRepository->update($id, $data);
            
            DB::commit();
            return $company;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating company: ' . $e->getMessage());
            throw $e;
        }
    }

    public function deleteCompany(int $id): bool
    {
        DB::beginTransaction();
        try {
            $result = $this->companyRepository->delete($id);
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting company: ' . $e->getMessage());
            throw $e;
        }
    }
}
