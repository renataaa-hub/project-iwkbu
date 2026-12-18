<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Import\UploadDocumentRequest;
use App\Services\Import\DocumentUploadService;
use Illuminate\Http\Request;

class DocumentUploadController extends Controller
{
    public function __construct(
        protected DocumentUploadService $documentUploadService
    ) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            return $this->documentUploadService->getDatatableData();
        }

        return view('master.documents.index');
    }

    public function store(UploadDocumentRequest $request)
    {
        try {
            $this->documentUploadService->handleFileUpload(
                $request->file('file'),
                auth()->id()
            );

            return redirect()->route('master.documents.index')
                ->with('success', 'Dokumen berhasil diunggah dan sedang diproses.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal mengunggah dokumen: ' . $e->getMessage());
        }
    }

    public function show(Request $request, int $id)
    {
        if ($request->ajax()) {
            return $this->documentUploadService->getRowsDatatableData($id);
        }

        // Just check if exists and pass ID to view
        $document = \App\Models\DocumentUpload::findOrFail($id);

        return view('master.documents.show', compact('document'));
    }

    public function destroy(int $id)
    {
        try {
            $this->documentUploadService->deleteDocumentWithRows($id);
            return redirect()->route('master.documents.index')
                ->with('success', 'Dokumen beserta datanya berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal menghapus dokumen: ' . $e->getMessage());
        }
    }

    public function progress(int $id)
    {
        $document = \App\Models\DocumentUpload::findOrFail($id);
        
        return response()->json([
            'status' => $document->status->value,
            'status_label' => $document->status->label(),
            'processed_rows' => $document->processed_rows,
            'total_rows' => $document->total_rows,
            'percentage' => $document->total_rows > 0 
                ? min(100, round(($document->processed_rows / $document->total_rows) * 100)) 
                : 0
        ]);
    }

    public function reset()
    {
        try {
            \Illuminate\Support\Facades\DB::transaction(function () {
                \Illuminate\Support\Facades\DB::statement('TRUNCATE TABLE collection_visit_photos, collection_visit_vehicles, collection_visits, payments, invoices, billing_items, billings, vehicles, companies, tariffs, vehicle_types, counters, document_upload_rows, document_uploads CASCADE;');
                // Cabang tidak boleh di-TRUNCATE ... CASCADE: users.branch_id merujuk ke branches,
                // sehingga seluruh akun pengguna akan ikut terhapus. Lepas relasinya lalu hapus biasa.
                \Illuminate\Support\Facades\DB::table('users')->update(['branch_id' => null]);
                \Illuminate\Support\Facades\DB::table('branches')->delete();
            });
            // File SPK bertanda tangan & foto kunjungan ikut dihapus agar tidak tertinggal tanpa data
            \Illuminate\Support\Facades\Storage::disk('local')->deleteDirectory('visits');
            
            return redirect()->route('master.documents.index')
                ->with('success', 'Seluruh data operasional berhasil di-reset menjadi 0.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal melakukan reset data: ' . $e->getMessage());
        }
    }

    public function download(int $id)
    {
        try {
            return $this->documentUploadService->downloadFile($id);
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal mengunduh dokumen: ' . $e->getMessage());
        }
    }

    public function execute(int $id)
    {
        try {
            $document = \App\Models\DocumentUpload::findOrFail($id);

            if ($document->status->value !== \App\Enums\DocumentUploadStatus::COMPLETED->value) {
                return redirect()->back()
                    ->with('error', 'Hanya dokumen dengan status "Selesai" yang dapat dieksekusi.');
            }

            // Set status to SYNCING immediately so UI can show progress bar
            $document->update(['status' => \App\Enums\DocumentUploadStatus::SYNCING->value]);

            \App\Jobs\SyncDocumentUploadJob::dispatch($id);

            return redirect()->back()
                ->with('success', 'Proses sinkronisasi data sedang berjalan di latar belakang.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal memulai proses sinkronisasi: ' . $e->getMessage());
        }
    }
}
