<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model CollectionVisitPhoto — Foto bukti kunjungan beserta lokasi & waktu.
 *
 * Koordinat dan waktu diambil dari metadata EXIF foto bila tersedia,
 * jika tidak dari lokasi perangkat (browser) saat foto diunggah.
 */
class CollectionVisitPhoto extends Model
{
    protected $fillable = [
        'collection_visit_id',
        'file_path',
        'stamped_path',
        'original_name',
        'latitude',
        'longitude',
        'accuracy',
        'taken_at',
        'location_source',
        'caption',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'accuracy' => 'float',
            'taken_at' => 'datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(CollectionVisit::class, 'collection_visit_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function getCoordinatesLabelAttribute(): string
    {
        if (!$this->hasLocation()) {
            return 'Lokasi tidak tersedia';
        }

        return sprintf('%.6f, %.6f', $this->latitude, $this->longitude);
    }

    public function getMapsUrlAttribute(): ?string
    {
        return $this->hasLocation()
            ? "https://www.google.com/maps?q={$this->latitude},{$this->longitude}"
            : null;
    }

    public function getLocationSourceLabelAttribute(): string
    {
        return match ($this->location_source) {
            'EXIF' => 'Metadata foto (GPS kamera)',
            'BROWSER' => 'Lokasi perangkat saat unggah',
            default => '-',
        };
    }

    public function displayPath(): string
    {
        return $this->stamped_path ?? $this->file_path;
    }
}
