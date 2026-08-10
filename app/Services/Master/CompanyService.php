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
        $query = $this->companyRepository->getDatatableQuery();

        return datatables()->eloquent($query)
            ->addIndexColumn()
            ->addColumn('action', function (Company $company) {
                return view('master.companies._action', compact('company'))->render();
            })
            ->addColumn('vehicles_count', function (Company $company) {
                return $company->vehicles_count ?? 0;
            })
            ->editColumn('is_active', function (Company $company) {
                if ($company->is_active) {
                    return '<span class="badge bg-success">Aktif</span>';
                }
                return '<span class="badge bg-danger">Nonaktif</span>';
            })
            ->rawColumns(['action', 'is_active'])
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
