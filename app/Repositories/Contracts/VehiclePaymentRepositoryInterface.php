<?php

namespace App\Repositories\Contracts;

interface VehiclePaymentRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Ambil semua pembayaran untuk kendaraan tertentu.
     */
    public function getByVehicleId(int $vehicleId): \Illuminate\Database\Eloquent\Collection;

    /**
     * Ambil pembayaran terbaru untuk kendaraan tertentu.
     */
    public function getLatestByVehicleId(int $vehicleId): ?\App\Models\VehiclePayment;
}
