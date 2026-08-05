<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreTariffRequest;
use App\Http\Requests\Master\UpdateTariffRequest;
use App\Models\Tariff;
use App\Models\VehicleType;
use App\Services\Master\TariffService;
use Illuminate\Http\Request;

class TariffController extends Controller
{
    public function __construct(
        protected TariffService $tariffService
    ) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            return $this->tariffService->getDatatableData();
        }

        $vehicleTypes = VehicleType::active()->orderBy('name')->get();
        return view('master.tariffs.index', compact('vehicleTypes'));
    }

    public function store(StoreTariffRequest $request)
    {
        try {
            $this->tariffService->createTariff($request->validated());
            return redirect()->route('master.tariffs.index')->with('success', 'Tarif berhasil ditambahkan.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal menambahkan tarif: ' . $e->getMessage());
        }
    }

    public function update(UpdateTariffRequest $request, Tariff $tariff)
    {
        try {
            $this->tariffService->updateTariff($tariff->id, $request->validated());
            return redirect()->route('master.tariffs.index')->with('success', 'Tarif berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui tarif: ' . $e->getMessage());
        }
    }

    public function destroy(Tariff $tariff)
    {
        try {
            if ($tariff->vehicles()->exists()) {
                return redirect()->back()->with('error', 'Gagal menghapus: Tarif ini masih digunakan oleh kendaraan.');
            }

            $this->tariffService->deleteTariff($tariff->id);
            return redirect()->route('master.tariffs.index')->with('success', 'Tarif berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus tarif: ' . $e->getMessage());
        }
    }
}
