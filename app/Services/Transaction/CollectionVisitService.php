<?php

namespace App\Services\Transaction;

use App\Enums\BillingStatus;
use App\Enums\CollectionVisitStatus;
use App\Models\Billing;
use App\Models\CollectionVisit;
use App\Models\CollectionVisitPhoto;
use App\Models\CollectionVisitVehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Alur kunjungan penagihan lapangan:
 * cetak tagihan → On Going (SPK, unggah SPK bertanda tangan, foto, keterangan kendaraan) → Selesai.
 */
class CollectionVisitService
{
    public function __construct(
        protected VisitPhotoProcessor $photoProcessor
    ) {}

    public function getDatatableData(CollectionVisitStatus $status)
    {
        $query = CollectionVisit::query()
            ->select('collection_visits.*')
            ->with(['company:id,code,name', 'billing:id,billing_number,total_amount,outstanding_amount', 'printedBy:id,name', 'completedBy:id,name'])
            ->withCount([
                'photos',
                'vehicles',
                'vehicles as remarked_count' => fn ($q) => $q->whereNotNull('remark'),
            ])
            ->where('collection_visits.status', $status);

        $timezone = config('iwkbu.visit.timezone');

        return datatables()->eloquent($query)
            ->addIndexColumn()
            ->addColumn('company_name', function (CollectionVisit $visit) {
                $code = e($visit->company?->code ?? '');
                return '<a href="' . route('transaction.visits.show', $visit) . '" class="fw-semibold">' . e($visit->company?->name ?? '-') . '</a>'
                    . ($code ? "<br><small class=\"text-muted\">Kode PO {$code}</small>" : '');
            })
            ->addColumn('billing_number', fn (CollectionVisit $visit) => $visit->billing?->billing_number ?? '-')
            ->addColumn('outstanding', fn (CollectionVisit $visit) => 'Rp ' . number_format($visit->billing?->outstanding_amount ?? 0, 0, ',', '.'))
            ->addColumn('vehicles_label', fn (CollectionVisit $visit) => number_format($visit->vehicles_count, 0, ',', '.') . ' unit')
            ->editColumn('printed_at', function (CollectionVisit $visit) use ($timezone) {
                return ($visit->printed_at?->timezone($timezone)->format('d/m/Y H:i') ?? '-')
                    . '<br><small class="text-muted">' . e($visit->printedBy?->name ?? '-') . '</small>';
            })
            ->editColumn('completed_at', function (CollectionVisit $visit) use ($timezone) {
                return ($visit->completed_at?->timezone($timezone)->format('d/m/Y H:i') ?? '-')
                    . '<br><small class="text-muted">' . e($visit->completedBy?->name ?? '-') . '</small>';
            })
            ->addColumn('progress', function (CollectionVisit $visit) {
                return view('transaction.visits._progress', compact('visit'))->render();
            })
            ->addColumn('action', function (CollectionVisit $visit) {
                return view('transaction.visits._action', compact('visit'))->render();
            })
            ->filterColumn('company_name', function ($query, $keyword) {
                $query->whereHas('company', fn ($q) => $q->where('name', 'ilike', "%{$keyword}%")->orWhere('code', 'ilike', "%{$keyword}%"));
            })
            ->filterColumn('billing_number', function ($query, $keyword) {
                $query->whereHas('billing', fn ($q) => $q->where('billing_number', 'ilike', "%{$keyword}%"));
            })
            ->rawColumns(['company_name', 'printed_at', 'completed_at', 'progress', 'action'])
            ->make(true);
    }

    public function countOngoing(): int
    {
        return CollectionVisit::ongoing()->count();
    }

    /**
     * Pindahkan tagihan yang belum lunas ke tab On Going saat dicetak.
     * Mencetak ulang tagihan yang sudah On Going/Selesai tidak mengubah apa pun.
     */
    public function startFromPrint(Billing $billing, int $userId): CollectionVisit
    {
        if ($existing = $billing->collectionVisit) {
            return $existing;
        }

        if (!in_array($billing->status, [BillingStatus::UNPAID, BillingStatus::PARTIAL], true)) {
            throw new \Exception('Hanya tagihan yang belum lunas yang dapat dipindahkan ke On Going.');
        }

        DB::beginTransaction();
        try {
            $visit = CollectionVisit::create([
                'billing_id' => $billing->id,
                'company_id' => $billing->company_id,
                'status' => CollectionVisitStatus::ONGOING,
                'printed_at' => now(),
                'printed_by' => $userId,
            ]);

            $billing->loadMissing('items');
            $now = now();
            CollectionVisitVehicle::insert($billing->items->map(fn ($item) => [
                'collection_visit_id' => $visit->id,
                'vehicle_id' => $item->vehicle_id,
                'billing_item_id' => $item->id,
                'plate_number' => $item->plate_number,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());

            DB::commit();
            return $visit;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error starting collection visit: ' . $e->getMessage());
            throw $e;
        }
    }

    public function suggestLetterNumber(): string
    {
        $now = now()->timezone(config('iwkbu.visit.timezone'));
        $sequence = CollectionVisit::withTrashed()
            ->whereNotNull('letter_created_at')
            ->whereYear('letter_created_at', $now->year)
            ->count() + 1;
        $romanMonths = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

        return sprintf('%03d/SPK-IWKBU/JR-JATIM/%s/%d', $sequence, $romanMonths[$now->month - 1], $now->year);
    }

    public function saveLetter(CollectionVisit $visit, array $data, int $userId): CollectionVisit
    {
        $this->ensureOngoing($visit);

        $officers = collect($data['officers'] ?? [])
            ->map(fn ($officer) => [
                'name' => trim($officer['name'] ?? ''),
                'nip' => trim($officer['nip'] ?? ''),
                'position' => trim($officer['position'] ?? ''),
            ])
            ->filter(fn ($officer) => $officer['name'] !== '')
            ->values()
            ->all();

        $visit->update([
            'letter_number' => $data['letter_number'],
            'letter_date' => $data['letter_date'],
            'visit_date' => $data['visit_date'],
            'officers' => $officers,
            'letter_notes' => $data['letter_notes'] ?? null,
            'signer_name' => $data['signer_name'],
            'signer_position' => $data['signer_position'],
            'signer_nip' => $data['signer_nip'] ?? null,
            'letter_created_by' => $visit->letter_created_by ?? $userId,
            'letter_created_at' => $visit->letter_created_at ?? now(),
        ]);

        return $visit;
    }

    public function uploadSignedLetter(CollectionVisit $visit, UploadedFile $file, int $userId): CollectionVisit
    {
        $this->ensureOngoing($visit);

        if (!$visit->hasLetter()) {
            throw new \Exception('Buat Surat Perintah Kerja terlebih dahulu sebelum mengunggah versi bertanda tangan.');
        }

        $oldPath = $visit->signed_letter_path;
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs("visits/{$visit->id}/signed-letter", 'spk-ttd-' . Str::random(8) . '.' . $extension, 'local');

        $visit->update([
            'signed_letter_path' => $path,
            'signed_letter_name' => $file->getClientOriginalName(),
            'signed_letter_uploaded_at' => now(),
            'signed_letter_uploaded_by' => $userId,
        ]);

        if ($oldPath && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }

        return $visit;
    }

    /**
     * @param  array{latitude?: ?float, longitude?: ?float, accuracy?: ?float, caption?: ?string}  $deviceLocation
     */
    public function addPhoto(CollectionVisit $visit, UploadedFile $file, array $deviceLocation, int $userId, string $userName): CollectionVisitPhoto
    {
        $this->ensureOngoing($visit);

        $exif = $this->photoProcessor->readExif($file->getRealPath());

        if ($exif['latitude'] !== null) {
            $latitude = $exif['latitude'];
            $longitude = $exif['longitude'];
            $accuracy = null;
            $source = 'EXIF';
        } elseif (isset($deviceLocation['latitude'], $deviceLocation['longitude'])) {
            $latitude = (float) $deviceLocation['latitude'];
            $longitude = (float) $deviceLocation['longitude'];
            $accuracy = isset($deviceLocation['accuracy']) ? (float) $deviceLocation['accuracy'] : null;
            $source = 'BROWSER';
        } else {
            throw new \Exception('Lokasi foto tidak ditemukan. Aktifkan GPS/izin lokasi di browser lalu unggah ulang, atau gunakan foto kamera yang menyimpan lokasi.');
        }

        $takenAt = $exif['taken_at'] ?? $this->capturedAt($deviceLocation['captured_at'] ?? null) ?? now();
        $directory = "visits/{$visit->id}/photos";
        $basename = 'foto-' . now()->format('YmdHis') . '-' . Str::random(6);
        $extension = strtolower($file->getClientOriginalExtension()) ?: 'jpg';
        $originalPath = $file->storeAs($directory, "{$basename}.{$extension}", 'local');

        $timezone = config('iwkbu.visit.timezone');
        $localTime = $takenAt->copy()->timezone($timezone);
        $coordinates = sprintf('%.6f, %.6f', $latitude, $longitude) . ($accuracy ? sprintf(' (±%d m)', round($accuracy)) : '');
        $stampedPath = $this->photoProcessor->stamp($file, "{$directory}/{$basename}-cap.jpg", [
            $localTime->locale('id')->translatedFormat('l, d F Y H:i:s') . ' ' . config('iwkbu.visit.timezone_label'),
            'Koordinat: ' . $coordinates,
            'Perusahaan: ' . ($visit->company?->name ?? '-'),
            'Petugas: ' . $userName,
        ]);

        return $visit->photos()->create([
            'file_path' => $originalPath,
            'stamped_path' => $stampedPath,
            'original_name' => $file->getClientOriginalName(),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'accuracy' => $accuracy,
            'taken_at' => $takenAt,
            'location_source' => $source,
            'caption' => $deviceLocation['caption'] ?? null,
            'uploaded_by' => $userId,
        ]);
    }

    /**
     * Waktu jepret dari kamera di aplikasi, agar jam pada cap foto sama dengan yang tampil di layar saat membidik.
     * Hanya dipakai bila wajar (maks. 10 menit sebelum unggah); selain itu dipakai waktu server.
     */
    private function capturedAt(?string $value): ?Carbon
    {
        if (!$value) {
            return null;
        }

        try {
            // Simpan dalam zona waktu aplikasi; Eloquent menyimpan jam apa adanya tanpa konversi
            $capturedAt = Carbon::parse($value)->timezone(config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }

        return $capturedAt->between(now()->subMinutes(10), now()->addMinute()) ? $capturedAt : null;
    }

    public function deletePhoto(CollectionVisit $visit, CollectionVisitPhoto $photo): void
    {
        $this->ensureOngoing($visit);

        Storage::disk('local')->delete(array_filter([$photo->file_path, $photo->stamped_path]));
        $photo->delete();
    }

    public function updateVehicleRemark(CollectionVisit $visit, CollectionVisitVehicle $vehicle, ?string $remark, ?string $notes, int $userId): CollectionVisitVehicle
    {
        $this->ensureOngoing($visit);

        $vehicle->update([
            'remark' => $remark ?: null,
            'notes' => $notes,
            'updated_by' => $userId,
        ]);

        return $vehicle;
    }

    /**
     * Isi keterangan semua kendaraan kunjungan. Catatan kosong tidak menimpa catatan yang sudah ada.
     */
    public function updateAllVehicleRemarks(CollectionVisit $visit, string $remark, ?string $notes, bool $onlyEmpty, int $userId): int
    {
        $this->ensureOngoing($visit);

        $values = ['remark' => $remark, 'updated_by' => $userId, 'updated_at' => now()];
        if (filled($notes)) {
            $values['notes'] = $notes;
        }

        return $visit->vehicles()
            ->when($onlyEmpty, fn ($q) => $q->whereNull('remark'))
            ->update($values);
    }

    public function complete(CollectionVisit $visit, ?string $notes, int $userId): CollectionVisit
    {
        $this->ensureOngoing($visit);

        if ($missing = $visit->missingRequirements()) {
            throw new \Exception('Kunjungan belum dapat diselesaikan: ' . implode(', ', $missing) . '.');
        }

        $visit->update([
            'status' => CollectionVisitStatus::COMPLETED,
            'completion_notes' => $notes,
            'completed_at' => now(),
            'completed_by' => $userId,
        ]);

        return $visit;
    }

    private function ensureOngoing(CollectionVisit $visit): void
    {
        if (!$visit->isOngoing()) {
            throw new \Exception('Kunjungan ini sudah selesai dan tidak dapat diubah lagi.');
        }
    }
}
