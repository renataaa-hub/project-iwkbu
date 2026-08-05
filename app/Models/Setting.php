<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Setting — Konfigurasi sistem runtime.
 *
 * Menyimpan konfigurasi yang bisa diubah tanpa mengubah kode.
 * Diakses melalui SettingService untuk caching.
 */
class Setting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'value',
        'type',
        'description',
    ];

    // =========================================================
    // SCOPES
    // =========================================================

    public function scopeByGroup($query, string $group)
    {
        return $query->where('group', $group);
    }

    public function scopeByKey($query, string $key)
    {
        return $query->where('key', $key);
    }

    // =========================================================
    // METHODS
    // =========================================================

    /**
     * Cast value berdasarkan tipe yang didefinisikan.
     */
    public function getCastedValueAttribute(): mixed
    {
        return match ($this->type) {
            'integer' => (int) $this->value,
            'boolean' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($this->value, true),
            'float', 'decimal' => (float) $this->value,
            default => $this->value,
        };
    }
}
