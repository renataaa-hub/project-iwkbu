<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\DocumentUpload;
use App\Models\DocumentUploadRow;
use App\Models\Company;
use App\Models\VehicleType;
use App\Models\Tariff;
use App\Models\Counter;
use App\Models\Vehicle;
use App\Enums\DocumentUploadStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncDocumentUploadJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels, Dispatchable;

    public $timeout = 3600; // 1 hour max

    public function __construct(
        protected int $documentUploadId
    ) {}

    public function handle(): void
    {
        $document = DocumentUpload::find($this->documentUploadId);
        
        if (!$document) {
            return;
        }

        $document->update(['status' => DocumentUploadStatus::SYNCING->value]);

        try {
            $processedCount = 0;

            // We'll process in chunks of 500 to keep memory low
            DocumentUploadRow::where('document_upload_id', $this->documentUploadId)
                ->orderBy('id')
                ->chunk(500, function ($rows) use (&$processedCount, $document) {
                    DB::beginTransaction();
                    try {
                        foreach ($rows as $row) {
                            $this->processRow($row);
                            $processedCount++;
                        }
                        
                        // Update progress
                        $document->update(['processed_rows' => $processedCount]);
                        DB::commit();
                    } catch (\Exception $e) {
                        DB::rollBack();
                        throw $e;
                    }
                });

            $document->update([
                'status' => DocumentUploadStatus::SYNCED->value
            ]);

        } catch (\Exception $e) {
            Log::error('Error syncing document ID ' . $this->documentUploadId . ': ' . $e->getMessage());
            
            $document->update([
                'status' => DocumentUploadStatus::FAILED->value,
                'error_message' => 'Gagal menyinkronkan data: ' . $e->getMessage()
            ]);
        }
    }

    protected function processRow(DocumentUploadRow $row): void
    {
        // 1. Resolve Company
        $company = null;
        if (!empty($row->kode_po)) {
            $company = Company::firstOrCreate(
                ['code' => $row->kode_po],
                [
                    'name' => $row->nama_po ?: 'Unknown PO',
                    'is_active' => true
                ]
            );
        }

        // 2. Resolve VehicleType
        $vehicleType = null;
        if (!empty($row->jenis_kendaraan)) {
            $parts = explode(' - ', $row->jenis_kendaraan, 2);
            $typeCode = $parts[0] ?? $row->jenis_kendaraan;
            $typeName = $parts[1] ?? $row->jenis_kendaraan;
            
            $vehicleType = VehicleType::firstOrCreate(
                ['code' => $typeCode],
                [
                    'name' => $typeName,
                    'is_active' => true
                ]
            );
        }

        // 3. Resolve Tariff
        $tariff = null;
        if ($vehicleType && $row->tarif > 0) {
            $tariff = Tariff::firstOrCreate(
                [
                    'vehicle_type_id' => $vehicleType->id,
                    'amount' => $row->tarif
                ],
                [
                    'code' => 'TRF-' . $vehicleType->code . '-' . (int)$row->tarif,
                    'name' => 'Tarif ' . $vehicleType->name,
                    'effective_date' => now(),
                    'is_active' => true
                ]
            );
        }

        // 4. Resolve Counter
        $counter = null;
        if (!empty($row->loket)) {
            $counter = Counter::firstOrCreate(
                ['code' => $row->loket],
                [
                    'branch_id' => 1, // Fallback to branch 1
                    'name' => 'Loket ' . $row->loket,
                    'is_active' => true
                ]
            );
        }

        // 5. Upsert Vehicle
        if (!empty($row->nomor_polisi)) {
            $vehicle = Vehicle::updateOrCreate(
                ['plate_number' => $row->nomor_polisi],
                [
                    'company_id' => $company?->id,
                    'vehicle_type_id' => $vehicleType?->id,
                    'tariff_id' => $tariff?->id,
                    'counter_id' => $counter?->id,
                    'registration_date' => $row->mulai_berlaku,
                    'expiry_date' => $row->akhir_berlaku,
                    'arrears_months' => (int) $row->jmlh_bulan_menunggak,
                    'payment_status' => $row->status_lunas_iwkbu,
                    'is_active' => true
                ]
            );
        }
    }
}
