<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreBranchRequest;
use App\Http\Requests\Master\UpdateBranchRequest;
use App\Models\Branch;
use App\Services\Master\BranchService;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function __construct(
        protected BranchService $branchService
    ) {}

    /**
     * Display a listing of the branches.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            return $this->branchService->getDatatableData();
        }

        return view('master.branches.index');
    }

    /**
     * Store a newly created branch in storage.
     */
    public function store(StoreBranchRequest $request)
    {
        try {
            $this->branchService->createBranch($request->validated());
            return redirect()->route('master.branches.index')->with('success', 'Cabang berhasil ditambahkan.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal menambahkan cabang: ' . $e->getMessage());
        }
    }

    /**
     * Update the specified branch in storage.
     */
    public function update(UpdateBranchRequest $request, Branch $branch)
    {
        try {
            $this->branchService->updateBranch($branch->id, $request->validated());
            return redirect()->route('master.branches.index')->with('success', 'Cabang berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui cabang: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified branch from storage.
     */
    public function destroy(Branch $branch)
    {
        try {
            // Cek apakah cabang masih memiliki kendaraan terdaftar
            if ($branch->vehicles()->exists()) {
                return redirect()->back()->with('error', 'Gagal menghapus: Cabang ini masih memiliki kendaraan yang terdaftar.');
            }

            $this->branchService->deleteBranch($branch->id);
            return redirect()->route('master.branches.index')->with('success', 'Cabang berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus cabang: ' . $e->getMessage());
        }
    }
}
