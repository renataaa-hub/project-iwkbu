<?php

namespace App\Models;

use App\Enums\VisitVehicleRemark;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model CollectionVisitVehicle — Keterangan petugas per kendaraan dalam satu kunjungan.
 */
class CollectionVisitVehicle extends Model
{
    protected $fillable = [
        'collection_visit_id',
        'vehicle_id',
        'billing_item_id',
        'plate_number',
        'remark',
        'notes',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'remark' => VisitVehicleRemark::class,
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(CollectionVisit::class, 'collection_visit_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function billingItem(): BelongsTo
    {
        return $this->belongsTo(BillingItem::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
