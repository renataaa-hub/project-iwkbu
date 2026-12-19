<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model Company — Perusahaan angkutan umum.
 *
 * Relasi:
 * - hasMany Vehicle (kendaraan milik perusahaan)
 * - hasMany Billing (tagihan ke perusahaan)
 */
class Company extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'address',
        'npwp',
        'phone',
        'email',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    // =========================================================
    // RELATIONSHIPS
    // =========================================================

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function collectionVisits(): HasMany
    {
        return $this->hasMany(CollectionVisit::class);
    }

    public function billings(): HasMany
    {
        return $this->hasMany(Billing::class);
    }

    // =========================================================
    // SCOPES
    // =========================================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch($query, ?string $search)
    {
        if (empty($search)) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('code', 'ilike', "%{$search}%")
              ->orWhere('name', 'ilike', "%{$search}%")
              ->orWhere('npwp', 'ilike', "%{$search}%");
        });
    }

    // =========================================================
    // ACCESSORS
    // =========================================================

    /**
     * Jumlah kendaraan aktif milik perusahaan.
     */
    public function getActiveVehiclesCountAttribute(): int
    {
        return $this->vehicles()->where('is_active', true)->count();
    }
}
