<?php

namespace App\Repositories\Eloquent;

use App\Models\VehiclePayment;
use App\Repositories\Contracts\VehiclePaymentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class VehiclePaymentRepository extends BaseRepository implements VehiclePaymentRepositoryInterface
{
    public function __construct(VehiclePayment $model)
    {
        parent::__construct($model);
    }

    /**
     * Ambil semua pembayaran untuk kendaraan tertentu, terbaru di atas.
     */
    public function getByVehicleId(int $vehicleId): Collection
    {
        return $this->model->newQuery()
            ->with('createdBy:id,name')
            ->where('vehicle_id', $vehicleId)
            ->orderByDesc('payment_date')
            ->get();
    }

    /**
     * Ambil pembayaran terakhir untuk kendaraan tertentu.
     */
    public function getLatestByVehicleId(int $vehicleId): ?VehiclePayment
    {
        return $this->model->newQuery()
            ->where('vehicle_id', $vehicleId)
            ->orderByDesc('payment_date')
            ->first();
    }
}
