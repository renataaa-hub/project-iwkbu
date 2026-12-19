<?php

namespace App\DTOs\Import;

class DocumentUploadRowDTO
{
    public function __construct(
        public readonly int $document_upload_id,
        public readonly int $row_number,
        public readonly ?string $nomor_polisi,
        public readonly ?string $status_kendaraan,
        public readonly ?string $kode_po,
        public readonly ?string $nama_po,
        public readonly ?string $nama_cabang,
        public readonly ?string $formula,
        public readonly ?float $tarif,
        public readonly ?string $jenis_kendaraan,
        public readonly ?string $tanggal_transaksi_terakhir,
        public readonly ?string $loket,
        public readonly ?string $mulai_berlaku,
        public readonly ?string $akhir_berlaku,
        public readonly ?string $status_lunas_iwkbu,
        public readonly ?int $jmlh_bulan_menunggak,
        public readonly ?float $jmlh_rp_menunggak,
    ) {}

    public function toArray(): array
    {
        return [
            'document_upload_id' => $this->document_upload_id,
            'row_number' => $this->row_number,
            'nomor_polisi' => $this->nomor_polisi,
            'status_kendaraan' => $this->status_kendaraan,
            'kode_po' => $this->kode_po,
            'nama_po' => $this->nama_po,
            'nama_cabang' => $this->nama_cabang,
            'formula' => $this->formula,
            'tarif' => $this->tarif,
            'jenis_kendaraan' => $this->jenis_kendaraan,
            'tanggal_transaksi_terakhir' => $this->tanggal_transaksi_terakhir,
            'loket' => $this->loket,
            'mulai_berlaku' => $this->mulai_berlaku,
            'akhir_berlaku' => $this->akhir_berlaku,
            'status_lunas_iwkbu' => $this->status_lunas_iwkbu,
            'jmlh_bulan_menunggak' => $this->jmlh_bulan_menunggak,
            'jmlh_rp_menunggak' => $this->jmlh_rp_menunggak,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
