<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreCounterRequest;
use App\Http\Requests\Master\UpdateCounterRequest;
use App\Models\Branch;
use App\Models\Counter;
use App\Services\Master\CounterService;
use Illuminate\Http\Request;

class CounterController extends Controller
{
    public function __construct(
        protected CounterService $counterService
    ) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            return $this->counterService->getDatatableData();
        }

        $branches = Branch::active()->orderBy('name')->get();
        return view('master.counters.index', compact('branches'));
    }

    public function store(StoreCounterRequest $request)
    {
        try {
            $this->counterService->createCounter($request->validated());
            return redirect()->route('master.counters.index')->with('success', 'Loket berhasil ditambahkan.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal menambahkan loket: ' . $e->getMessage());
        }
    }

    public function update(UpdateCounterRequest $request, Counter $counter)
    {
        try {
            $this->counterService->updateCounter($counter->id, $request->validated());
            return redirect()->route('master.counters.index')->with('success', 'Loket berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui loket: ' . $e->getMessage());
        }
    }

    public function destroy(Counter $counter)
    {
        try {
            if ($counter->vehicles()->exists()) {
                return redirect()->back()->with('error', 'Gagal menghapus: Loket ini masih memiliki kendaraan yang terdaftar.');
            }

            $this->counterService->deleteCounter($counter->id);
            return redirect()->route('master.counters.index')->with('success', 'Loket berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus loket: ' . $e->getMessage());
        }
    }
}
