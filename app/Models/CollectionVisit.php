<?php

namespace App\Models;

use App\Enums\CollectionVisitStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model CollectionVisit — Kunjungan penagihan lapangan untuk satu tagihan.
 *
 * Dibuat otomatis saat tagihan dicetak oleh petugas (tab "On Going"),
 * lalu berpindah ke tab "Data Selesai" setelah dikonfirmasi selesai.
 *
 * Relasi:
 * - belongsTo Billing, Company
 * - belongsTo User (printed_by, letter_created_by, signed_letter_uploaded_by, completed_by)
 * - hasMany CollectionVisitPhoto
 * - hasMany CollectionVisitVehicle
 */
class CollectionVisit extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'billing_id',
        'company_id',
        'status',
        'printed_at',
        'printed_by',
        'letter_number',
        'letter_date',
        'visit_date',
        'officers',
        'letter_notes',
        'signer_name',
        'signer_position',
        'signer_nip',
        'letter_created_by',
        'letter_created_at',
        'signed_letter_path',
        'signed_letter_name',
        'signed_letter_uploaded_at',
        'signed_letter_uploaded_by',
        'completion_notes',
        'completed_at',
        'completed_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => CollectionVisitStatus::class,
            'printed_at' => 'datetime',
            'letter_date' => 'date',
            'visit_date' => 'date',
            'officers' => 'array',
            'letter_created_at' => 'datetime',
            'signed_letter_uploaded_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    // =========================================================
    // RELATIONSHIPS
    // =========================================================

    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function printedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'printed_by');
    }

    public function letterCreatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'letter_created_by');
    }

    public function signedLetterUploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_letter_uploaded_by');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(CollectionVisitPhoto::class)->orderBy('id');
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(CollectionVisitVehicle::class)->orderBy('plate_number');
    }

    // =========================================================
    // SCOPES
    // =========================================================

    public function scopeOngoing($query)
    {
        return $query->where('status', CollectionVisitStatus::ONGOING);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', CollectionVisitStatus::COMPLETED);
    }

    // =========================================================
    // HELPERS
    // =========================================================

    public function isOngoing(): bool
    {
        return $this->status === CollectionVisitStatus::ONGOING;
    }

    public function hasLetter(): bool
    {
        return $this->letter_created_at !== null;
    }

    public function hasSignedLetter(): bool
    {
        return $this->signed_letter_path !== null;
    }

    public function signedLetterIsPdf(): bool
    {
        return $this->hasSignedLetter() && str_ends_with(strtolower($this->signed_letter_path), '.pdf');
    }

    /**
     * Daftar syarat yang belum terpenuhi sebelum kunjungan bisa diselesaikan.
     *
     * @return array<int, string>
     */
    public function missingRequirements(): array
    {
        $missing = [];

        if (!$this->hasLetter()) {
            $missing[] = 'Surat Perintah Kerja belum dibuat';
        }
        if (!$this->hasSignedLetter()) {
            $missing[] = 'SPK bertanda tangan & stempel belum diunggah';
        }
        if ($this->photos()->count() === 0) {
            $missing[] = 'Foto kunjungan belum diunggah';
        }

        return $missing;
    }
}
