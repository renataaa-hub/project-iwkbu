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

            \App\Jobs\SyncDocumentUploadJob::dispatch($id);

            return redirect()->back()
                ->with('success', 'Proses sinkronisasi data sedang berjalan di latar belakang.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal memulai proses sinkronisasi: ' . $e->getMessage());
        }
    }
}
