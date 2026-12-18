<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreCompanyRequest;
use App\Http\Requests\Master\UpdateCompanyRequest;
use App\Models\Branch;
use App\Models\Company;
use App\Services\Master\CompanyService;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function __construct(
        protected CompanyService $companyService
    ) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            return $this->companyService->getDatatableData();
        }

        return view('master.companies.index', [
            'filterBranch' => $request->filled('branch_id') ? Branch::find($request->integer('branch_id')) : null,
        ]);
    }

    public function store(StoreCompanyRequest $request)
    {
        try {
            $this->companyService->createCompany($request->validated());
            return redirect()->route('master.companies.index')->with('success', 'Perusahaan berhasil ditambahkan.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal menambahkan perusahaan: ' . $e->getMessage());
        }
    }

    public function update(UpdateCompanyRequest $request, Company $company)
    {
        try {
            $this->companyService->updateCompany($company->id, $request->validated());
            return redirect()->route('master.companies.index')->with('success', 'Perusahaan berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui perusahaan: ' . $e->getMessage());
        }
    }

    public function destroy(Company $company)
    {
        try {
            if ($company->vehicles()->exists()) {
                return redirect()->back()->with('error', 'Gagal menghapus: Perusahaan ini masih memiliki kendaraan.');
            }
            if ($company->billings()->exists()) {
                return redirect()->back()->with('error', 'Gagal menghapus: Perusahaan ini memiliki riwayat tagihan.');
            }

            $this->companyService->deleteCompany($company->id);
            return redirect()->route('master.companies.index')->with('success', 'Perusahaan berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus perusahaan: ' . $e->getMessage());
        }
    }
}
