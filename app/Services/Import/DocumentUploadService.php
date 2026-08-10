<?php

namespace App\Services\Import;

use App\DTOs\Import\DocumentUploadDTO;
use App\Enums\DocumentUploadStatus;
use App\Imports\VehicleDataImport;
use App\Models\DocumentUpload;
use App\Repositories\Contracts\DocumentUploadRepositoryContract;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class DocumentUploadService
{
    public function __construct(
        protected DocumentUploadRepositoryContract $repository
    ) {}

    public function getDatatableData()
    {
        $query = $this->repository->getDatatableQuery();

        return datatables()->eloquent($query)
            ->addIndexColumn()
            ->addColumn('action', function (DocumentUpload $document) {
                return view('master.documents._action', compact('document'))->render();
            })
            ->editColumn('status', function (DocumentUpload $document) {
                $color = $document->status->color();
                $label = $document->status->label();
                return "<span class=\"badge bg-{$color}\">{$label}</span>";
            })
            ->editColumn('uploaded_at', function (DocumentUpload $document) {
                return $document->uploaded_at->format('d M Y H:i');
            })
            ->editColumn('user_name', function (DocumentUpload $document) {
                return $document->user->name ?? '-';
            })
            ->rawColumns(['action', 'status'])
            ->make(true);
    }

    public function getRowsDatatableData(int $documentUploadId)
    {
        $query = $this->repository->getRowsQuery($documentUploadId);

        return datatables()->eloquent($query)
            ->editColumn('tanggal_transaksi_terakhir', function ($row) {
                return $row->tanggal_transaksi_terakhir ? \Carbon\Carbon::parse($row->tanggal_transaksi_terakhir)->format('d M Y') : '-';
            })
            ->editColumn('mulai_berlaku', function ($row) {
                return $row->mulai_berlaku ? \Carbon\Carbon::parse($row->mulai_berlaku)->format('d M Y') : '-';
            })
            ->editColumn('akhir_berlaku', function ($row) {
                return $row->akhir_berlaku ? \Carbon\Carbon::parse($row->akhir_berlaku)->format('d M Y') : '-';
            })
            ->editColumn('tarif', function ($row) {
                return $row->tarif ? 'Rp ' . number_format($row->tarif, 0, ',', '.') : '-';
            })
            ->editColumn('jmlh_rp_menunggak', function ($row) {
                return $row->jmlh_rp_menunggak ? 'Rp ' . number_format($row->jmlh_rp_menunggak, 0, ',', '.') : '-';
            })
            ->make(true);
    }

    public function handleFileUpload(UploadedFile $file, int $userId): DocumentUpload
    {
        DB::beginTransaction();
        try {
            $originalName = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $storedName = time() . '_' . uniqid() . '.' . $extension;
            
            // Store file securely
            $dateFolder = now()->format('Y-m-d');
            $path = $file->storeAs("documents/{$userId}/{$dateFolder}", $storedName, 'local');

            $dto = new DocumentUploadDTO(
                user_id: $userId,
                original_filename: $originalName,
                stored_filename: $storedName,
                file_path: $path,
                file_size: $file->getSize(),
                status: DocumentUploadStatus::PROCESSING
            );

            // Create initial record
            $document = $this->repository->create($dto->toArray());
            DB::commit();

            // Note: In production, the parsing should be queued.
            // For now, we process synchronously.
            $this->processExcelFile($document);

            return $document;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error uploading document: ' . $e->getMessage());
            throw $e;
        }
    }

    public function processExcelFile(DocumentUpload $document): void
    {
        try {
            // Import data chunk by chunk
            Excel::import(new VehicleDataImport($document->id), $document->file_path, 'local');

            // Update total rows and status
            $totalRows = $this->repository->getRowsQuery($document->id)->count();
            
            $this->repository->update($document->id, [
                'total_rows' => $totalRows,
                'status' => DocumentUploadStatus::COMPLETED->value
            ]);

        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            $failures = $e->failures();
            $errorMsg = "Validasi Excel gagal pada baris " . $failures[0]->row();
            
            $this->repository->update($document->id, [
                'status' => DocumentUploadStatus::FAILED->value,
                'error_message' => $errorMsg
            ]);
        } catch (\Exception $e) {
            Log::error('Error processing excel: ' . $e->getMessage());
            
            $this->repository->update($document->id, [
                'status' => DocumentUploadStatus::FAILED->value,
                'error_message' => 'Format file tidak sesuai atau file rusak. Pastikan struktur kolom sesuai dengan format.'
            ]);
        }
    }

    public function deleteDocumentWithRows(int $id): bool
    {
        DB::beginTransaction();
        try {
            $document = $this->repository->find($id);
            
            // Soft delete the document (rows will cascade or can be left as is depending on DB constraints, 
            // but we added cascade on foreign key, though soft deletes don't trigger DB cascade usually.
            // So we explicitly delete rows if needed, or rely on application logic).
            // Actually, for audit, we just soft delete the parent.
            $this->repository->delete($id);
            
            // Optional: physically remove file or keep for audit
            // if (Storage::disk('local')->exists($document->file_path)) {
            //     Storage::disk('local')->delete($document->file_path);
            // }

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting document: ' . $e->getMessage());
            throw $e;
        }
    }
    
    public function downloadFile(int $id)
    {
        $document = $this->repository->find($id);
        if (!Storage::disk('local')->exists($document->file_path)) {
            throw new \Exception("File tidak ditemukan di server.");
        }
        
        return Storage::disk('local')->download($document->file_path, $document->original_filename);
    }
}
