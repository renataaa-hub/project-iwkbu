<?php

namespace App\Enums;

/**
 * Keterangan kondisi kendaraan hasil kunjungan petugas ke perusahaan.
 */
enum VisitVehicleRemark: string
{
    case SUDAH_BAYAR = 'SUDAH_BAYAR';
    case RUSAK_SEMENTARA = 'RUSAK_SEMENTARA';
    case CADANGAN = 'CADANGAN';
    case RUSAK_SELAMANYA = 'RUSAK_SELAMANYA';
    case DIJUAL = 'DIJUAL';
    case UBAH_SIFAT = 'UBAH_SIFAT';

    public function label(): string
    {
        return match ($this) {
            self::SUDAH_BAYAR => 'Sudah Bayar',
            self::RUSAK_SEMENTARA => 'Rusak Sementara',
            self::CADANGAN => 'Cadangan',
            self::RUSAK_SELAMANYA => 'Rusak Selamanya',
            self::DIJUAL => 'Dijual',
            self::UBAH_SIFAT => 'Ubah Sifat',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::SUDAH_BAYAR => 'success',
            self::RUSAK_SEMENTARA => 'warning',
            self::CADANGAN => 'info',
            self::RUSAK_SELAMANYA => 'danger',
            self::DIJUAL => 'secondary',
            self::UBAH_SIFAT => 'primary',
        };
    }
}
