<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\DocumentUpload;
use App\Models\DocumentUploadRow;
use App\Models\Branch;
use App\Models\Company;
use App\Models\VehicleType;
use App\Models\Tariff;
use App\Models\Counter;
use App\Models\Vehicle;
use App\Enums\DocumentUploadStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SyncDocumentUploadJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels, Dispatchable;

    public $timeout = 3600; // 1 hour max

    /**
     * Cache cabang per nama selama satu kali sinkronisasi.
     *
     * @var array<string, int>
     */
    protected array $branchIds = [];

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

            // Automatically generate billings from the newly synced vehicle data
            // so the dashboard financial numbers are updated accurately.
            \Illuminate\Support\Facades\Artisan::call('migrate:billings');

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

        // 4. Resolve Branch (Nama Cabang / Wilayah)
        $branchId = $this->resolveBranchId($row->nama_cabang);

        // 5. Resolve Counter (kode loket)
        $counter = null;
        if (!empty($row->loket)) {
            $counter = Counter::firstOrCreate(
                ['code' => $row->loket],
                [
                    'name' => 'Loket ' . $row->loket,
                    'is_active' => true
                ]
            );
        }

        // 6. Upsert Vehicle
        if (!empty($row->nomor_polisi)) {
            $vehicle = Vehicle::updateOrCreate(
                ['plate_number' => $row->nomor_polisi],
                [
                    'company_id' => $company?->id,
                    'branch_id' => $branchId,
                    'vehicle_type_id' => $vehicleType?->id,
                    'tariff_id' => $tariff?->id,
                    'counter_id' => $counter?->id,
                    'registration_date' => $row->mulai_berlaku,
                    'expiry_date' => $row->akhir_berlaku,
                    'arrears_months' => Vehicle::monthsOverdue($row->akhir_berlaku),
                    'payment_status' => Vehicle::resolvePaymentStatus($row->akhir_berlaku, $row->status_lunas_iwkbu),
                    'vehicle_status' => $row->status_kendaraan ? strtoupper(trim($row->status_kendaraan)) : null,
                    'is_active' => true
                ]
            );
        }
    }

    protected function resolveBranchId(?string $name): ?int
    {
        // Rapikan spasi ganda/berlebih, mis. "LOKET KANWIL " -> "LOKET KANWIL"
        $name = preg_replace('/\s+/', ' ', trim((string) $name));
        if ($name === '') {
            return null;
        }

        if (!isset($this->branchIds[$name])) {
            $branch = Branch::firstOrCreate(
                ['name' => $name],
                [
                    'code' => $this->generateBranchCode($name),
                    'is_active' => true,
                ]
            );
            $this->branchIds[$name] = $branch->id;
        }

        return $this->branchIds[$name];
    }

    protected function generateBranchCode(string $name): string
    {
        // Kolom branches.code maksimal 20 karakter
        $base = Str::upper(Str::slug($name, '_'));
        $code = Str::limit($base, 20, '');
        $suffix = 2;

        while (Branch::withTrashed()->where('code', $code)->exists()) {
            $tail = '_' . $suffix++;
            $code = Str::limit($base, 20 - strlen($tail), '') . $tail;
        }

        return $code;
    }
}
