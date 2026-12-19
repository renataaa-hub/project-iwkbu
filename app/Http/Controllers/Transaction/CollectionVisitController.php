<?php

namespace App\Http\Controllers\Transaction;

use App\Enums\BillingStatus;
use App\Enums\CollectionVisitStatus;
use App\Enums\VisitVehicleRemark;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\CompleteVisitRequest;
use App\Http\Requests\Transaction\SaveVisitLetterRequest;
use App\Http\Requests\Transaction\StoreVisitPhotoRequest;
use App\Http\Requests\Transaction\UpdateVisitVehicleRequest;
use App\Http\Requests\Transaction\UploadSignedLetterRequest;
use App\Models\Billing;
use App\Models\CollectionVisit;
use App\Models\CollectionVisitPhoto;
use App\Models\CollectionVisitVehicle;
use App\Services\Transaction\CollectionVisitPdfService;
use App\Services\Transaction\CollectionVisitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Tab "On Going" dan "Data Selesai" untuk kunjungan penagihan lapangan.
 */
class CollectionVisitController extends Controller
{
    public function __construct(
        protected CollectionVisitService $visitService,
        protected CollectionVisitPdfService $pdfService
    ) {}

    public function ongoing(Request $request)
    {
        if ($request->ajax()) {
            return $this->visitService->getDatatableData(CollectionVisitStatus::ONGOING);
        }

        return view('transaction.visits.ongoing');
    }

    public function completed(Request $request)
    {
        if ($request->ajax()) {
            return $this->visitService->getDatatableData(CollectionVisitStatus::COMPLETED);
        }

        return view('transaction.visits.completed');
    }

    /**
     * Dipanggil dari halaman tagihan saat tombol "Cetak Tagihan" ditekan.
     */
    public function markPrinted(Billing $billing)
    {
        try {
            $visit = $this->visitService->startFromPrint($billing, auth()->id());

            return response()->json([
                'message' => 'Tagihan dipindahkan ke tab On Going.',
                'redirect' => route('transaction.visits.show', $visit),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function show(CollectionVisit $visit)
    {
        $this->authorizeView($visit);

        $visit->load([
            'company', 'billing.payments', 'printedBy', 'letterCreatedBy', 'signedLetterUploadedBy', 'completedBy',
            'photos.uploadedBy', 'vehicles.vehicle.vehicleType', 'vehicles.vehicle.branch', 'vehicles.updatedBy',
        ]);

        $canManage = $visit->isOngoing() && auth()->user()->can('visits.manage');

        return view('transaction.visits.show', [
            'visit' => $visit,
            'remarks' => VisitVehicleRemark::cases(),
            'canManage' => $canManage,
            // Pembayaran dicatat dari halaman ini selama kunjungan berjalan dan tagihan belum lunas
            'canPay' => $canManage
                && auth()->user()->can('payments.create')
                && in_array($visit->billing?->status, [BillingStatus::UNPAID, BillingStatus::PARTIAL], true),
        ]);
    }

    public function editLetter(CollectionVisit $visit)
    {
        if (!$visit->isOngoing()) {
            return redirect()->route('transaction.visits.show', $visit)->with('error', 'Kunjungan sudah selesai; SPK tidak dapat diubah.');
        }

        $visit->load(['company', 'billing']);

        return view('transaction.visits.letter', [
            'visit' => $visit,
            'suggestedNumber' => $visit->letter_number ?? $this->visitService->suggestLetterNumber(),
            'officers' => $visit->officers ?: [['name' => auth()->user()->name, 'nip' => '', 'position' => 'Petugas Penagihan IWKBU']],
        ]);
    }

    public function updateLetter(SaveVisitLetterRequest $request, CollectionVisit $visit)
    {
        try {
            $this->visitService->saveLetter($visit, $request->validated(), auth()->id());

            return redirect()->route('transaction.visits.show', $visit)
                ->with('success', 'Surat Perintah Kerja tersimpan. Silakan cetak PDF-nya untuk ditandatangani perusahaan.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan SPK: ' . $e->getMessage());
        }
    }

    public function letterPdf(CollectionVisit $visit)
    {
        $this->authorizeView($visit);

        if (!$visit->hasLetter()) {
            return redirect()->route('transaction.visits.show', $visit)->with('error', 'SPK belum dibuat.');
        }

        return response($this->pdfService->letter($visit), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $this->fileName($visit, 'SPK') . '"',
        ]);
    }

    public function uploadSignedLetter(UploadSignedLetterRequest $request, CollectionVisit $visit)
    {
        try {
            $this->visitService->uploadSignedLetter($visit, $request->file('signed_letter'), auth()->id());

            return redirect()->route('transaction.visits.show', $visit)->with('success', 'SPK bertanda tangan berhasil diunggah.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengunggah SPK: ' . $e->getMessage());
        }
    }

    public function signedLetter(CollectionVisit $visit)
    {
        $this->authorizeView($visit);
        abort_unless($visit->hasSignedLetter() && Storage::disk('local')->exists($visit->signed_letter_path), 404);

        return Storage::disk('local')->response($visit->signed_letter_path, $visit->signed_letter_name);
    }

    public function storePhoto(StoreVisitPhotoRequest $request, CollectionVisit $visit)
    {
        try {
            $this->visitService->addPhoto(
                $visit,
                $request->file('photo'),
                $request->only(['latitude', 'longitude', 'accuracy', 'caption', 'captured_at']),
                auth()->id(),
                auth()->user()->name
            );

            return redirect()->route('transaction.visits.show', $visit)->with('success', 'Foto kunjungan berhasil diunggah.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengunggah foto: ' . $e->getMessage());
        }
    }

    public function photo(CollectionVisit $visit, CollectionVisitPhoto $photo, Request $request)
    {
        $this->authorizeView($visit);
        abort_unless($photo->collection_visit_id === $visit->id, 404);

        $path = $request->boolean('original') ? $photo->file_path : $photo->displayPath();
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function destroyPhoto(CollectionVisit $visit, CollectionVisitPhoto $photo)
    {
        abort_unless(auth()->user()->can('visits.manage') && $photo->collection_visit_id === $visit->id, 403);

        try {
            $this->visitService->deletePhoto($visit, $photo);

            return redirect()->route('transaction.visits.show', $visit)->with('success', 'Foto kunjungan dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal menghapus foto: ' . $e->getMessage());
        }
    }

    public function updateVehicle(UpdateVisitVehicleRequest $request, CollectionVisit $visit, CollectionVisitVehicle $visitVehicle)
    {
        abort_unless($visitVehicle->collection_visit_id === $visit->id, 404);

        try {
            $vehicle = $this->visitService->updateVehicleRemark(
                $visit,
                $visitVehicle,
                $request->validated('remark'),
                $request->validated('notes'),
                auth()->id()
            );

            return response()->json([
                'message' => 'Keterangan ' . $vehicle->plate_number . ' tersimpan.',
                'remarked' => $visit->vehicles()->whereNotNull('remark')->count(),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Isi keterangan & catatan banyak kendaraan sekaligus, mis. semua kendaraan sudah bayar.
     */
    public function updateAllVehicles(Request $request, CollectionVisit $visit)
    {
        $data = $request->validate([
            'remark' => ['required', Rule::enum(VisitVehicleRemark::class)],
            'notes' => ['nullable', 'string', 'max:500'],
            'only_empty' => ['boolean'],
        ]);

        try {
            $updated = $this->visitService->updateAllVehicleRemarks(
                $visit,
                $data['remark'],
                $data['notes'] ?? null,
                $request->boolean('only_empty'),
                auth()->id()
            );

            return response()->json([
                'message' => $updated . ' kendaraan diisi "' . VisitVehicleRemark::from($data['remark'])->label() . '".',
                'remarked' => $visit->vehicles()->whereNotNull('remark')->count(),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function complete(CompleteVisitRequest $request, CollectionVisit $visit)
    {
        try {
            $this->visitService->complete($visit, $request->validated('completion_notes'), auth()->id());

            return redirect()->route('transaction.visits.completed')
                ->with('success', "Kunjungan ke {$visit->company?->name} selesai dan dipindahkan ke Data Selesai.");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function report(CollectionVisit $visit)
    {
        $this->authorizeView($visit);

        return response($this->pdfService->report($visit), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $this->fileName($visit, 'Laporan-Kunjungan') . '"',
        ]);
    }

    /**
     * On Going: Super Admin, Admin, Petugas. Data Selesai: semua role.
     */
    private function authorizeView(CollectionVisit $visit): void
    {
        $permission = $visit->isOngoing() ? 'visits.view' : 'visits.completed';
        abort_unless(auth()->user()->can($permission), 403);
    }

    private function fileName(CollectionVisit $visit, string $prefix): string
    {
        return $prefix . '-' . Str::slug($visit->company?->name ?? 'perusahaan') . '-' . ($visit->billing?->id ?? $visit->id) . '.pdf';
    }
}
