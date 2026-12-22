<?php

namespace App\Imports;

use App\DTOs\Import\DocumentUploadRowDTO;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use App\Models\DocumentUploadRow;

// WithCalculatedFormulas: Excel IWKBU memakai rumus (STATUS LUNAS, BULAN & Rp MENUNGGAK);
// tanpa ini yang terbaca adalah teks rumusnya, bukan hasilnya.
class VehicleDataImport implements ToCollection, WithHeadingRow, WithChunkReading, WithMultipleSheets, WithCalculatedFormulas
{
    private int $documentUploadId;
    private int $rowCounter = 1; // Start after header

    public function __construct(int $documentUploadId)
    {
        $this->documentUploadId = $documentUploadId;
    }

    public function sheets(): array
    {
        // Process the first sheet regardless of its exact name
        return [
            0 => $this,
        ];
    }

    public function collection(Collection $rows)
    {
        $insertData = [];
        
        foreach ($rows as $row) {
            $this->rowCounter++;
            
            // Skip empty rows (based on nomor_polisi)
            if (empty(trim($row['nomor_polisi'] ?? ''))) {
                continue;
            }

            $dto = new DocumentUploadRowDTO(
                document_upload_id: $this->documentUploadId,
                row_number: $this->rowCounter,
                nomor_polisi: $row['nomor_polisi'] ?? null,
                status_kendaraan: $row['status_kendaraan'] ?? null,
                kode_po: $row['kode_po'] ?? null,
                nama_po: $row['nama_po'] ?? null,
                nama_cabang: $row['nama_cabang_wilayah'] ?? $row['nama_cabang'] ?? null,
                formula: $row['formula'] ?? null,
                tarif: $this->parseFloat($row['tarif'] ?? null),
                jenis_kendaraan: $row['jenis_kendaraan'] ?? null,
                tanggal_transaksi_terakhir: $this->parseDate($row['tanggal_transaksi_terakhir'] ?? null),
                loket: $row['loket'] ?? null,
                mulai_berlaku: $this->parseDate($row['mulai_berlaku'] ?? null),
                akhir_berlaku: $this->parseDate($row['akhir_berlaku'] ?? null),
                status_lunas_iwkbu: $row['status_lunas_iwkbu'] ?? null,
                jmlh_bulan_menunggak: is_numeric($row['jmlh_bulan_menunggak'] ?? null) ? max(0, (int) $row['jmlh_bulan_menunggak']) : null,
                jmlh_rp_menunggak: $this->parseFloat($row['jmlh_rp_menunggak'] ?? null)
            );

            $insertData[] = $dto->toArray();
        }

        if (!empty($insertData)) {
            // Bulk insert chunk
            DocumentUploadRow::insert($insertData);
        }
    }

    public function chunkSize(): int
    {
        return 1000;
    }
    
    private function parseDate($value): ?string
    {
        if (empty($value)) return null;
        
        // Handle Excel numeric dates if maatwebsite/excel doesn't automatically format it
        if (is_numeric($value)) {
            return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value)->format('Y-m-d');
        }
        
        try {
            return \Carbon\Carbon::parse($value)->format('Y-m-d');
        } catch (\Exception $e) {
            return null; // Return null if date format is totally unrecognized
        }
    }
    
    private function parseFloat($value): ?float
    {
        if (empty($value)) return null;
        if (is_int($value) || is_float($value)) return (float) $value;
        // Nilai error rumus Excel (#NUM!, #VALUE!, dst.) atau sisa teks rumus bukan angka
        if (is_string($value) && (str_starts_with($value, '#') || str_starts_with($value, '='))) return null;
        // Remove non-numeric characters except dot and comma
        $cleanString = preg_replace('/[^0-9.,]/', '', $value);
        // Replace comma with dot if needed (depending on locale)
        $cleanString = str_replace(',', '.', $cleanString);
        return (float) $cleanString;
    }
}
