<?php

namespace App\Services\Transaction;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Membaca metadata lokasi & waktu foto kunjungan, lalu membuat salinan
 * foto dengan cap (tanggal, jam, koordinat, perusahaan, petugas) yang
 * terlihat langsung pada gambar.
 */
class VisitPhotoProcessor
{
    /**
     * Ambil koordinat dan waktu pengambilan dari EXIF (hanya JPEG).
     *
     * @return array{latitude: ?float, longitude: ?float, taken_at: ?Carbon}
     */
    public function readExif(string $path): array
    {
        $result = ['latitude' => null, 'longitude' => null, 'taken_at' => null];

        if (!function_exists('exif_read_data')) {
            return $result;
        }

        $exif = @exif_read_data($path);
        if (!is_array($exif)) {
            return $result;
        }

        if (!empty($exif['GPSLatitude']) && !empty($exif['GPSLongitude'])) {
            $lat = $this->gpsToDecimal($exif['GPSLatitude'], $exif['GPSLatitudeRef'] ?? 'N');
            $lng = $this->gpsToDecimal($exif['GPSLongitude'], $exif['GPSLongitudeRef'] ?? 'E');

            // Abaikan koordinat 0,0 yang biasanya berarti GPS kosong
            if ($lat !== null && $lng !== null && !($lat == 0.0 && $lng == 0.0)) {
                $result['latitude'] = $lat;
                $result['longitude'] = $lng;
            }
        }

        $dateTime = $exif['DateTimeOriginal'] ?? $exif['DateTime'] ?? null;
        if ($dateTime) {
            try {
                // Jam kamera adalah jam lokal perangkat
                $result['taken_at'] = Carbon::createFromFormat('Y:m:d H:i:s', $dateTime, config('iwkbu.visit.timezone'))
                    ->timezone(config('app.timezone'));
            } catch (\Throwable) {
                // format tanggal EXIF tidak dikenali
            }
        }

        return $result;
    }

    /**
     * Simpan salinan foto yang sudah diberi cap di disk lokal.
     *
     * @param  array<int, string>  $lines
     */
    public function stamp(UploadedFile $file, string $targetPath, array $lines): ?string
    {
        // Foto kamera HP (12 MP+) butuh memori besar saat diolah GD
        $limit = ini_get('memory_limit');
        if (preg_match('/^(\d+)M$/i', $limit, $m) && (int) $m[1] < 512) {
            ini_set('memory_limit', '512M');
        }

        $source = $file->getRealPath();
        $image = match (strtolower($file->getClientOriginalExtension())) {
            'png' => @imagecreatefrompng($source),
            default => @imagecreatefromjpeg($source),
        };

        if (!$image) {
            return null;
        }

        $image = $this->applyOrientation($image, $source);
        $image = $this->resize($image, (int) config('iwkbu.visit.photo_max_dimension', 1600));

        $width = imagesx($image);
        $height = imagesy($image);
        $font = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf');
        $fontBold = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
        $fontSize = max(11, (int) round($width / 70));
        $lineHeight = (int) round($fontSize * 1.6);
        $padding = (int) round($fontSize * 0.9);
        $bandHeight = $padding * 2 + $lineHeight * count($lines);

        $band = imagecolorallocatealpha($image, 0, 0, 0, 50);
        imagefilledrectangle($image, 0, $height - $bandHeight, $width, $height, $band);

        $white = imagecolorallocate($image, 255, 255, 255);
        $y = $height - $bandHeight + $padding + $fontSize;
        foreach ($lines as $index => $line) {
            imagettftext($image, $fontSize, 0, $padding, $y, $white, $index === 0 ? $fontBold : $font, $line);
            $y += $lineHeight;
        }

        ob_start();
        imagejpeg($image, null, 85);
        $contents = ob_get_clean();
        imagedestroy($image);

        Storage::disk('local')->put($targetPath, $contents);

        return $targetPath;
    }

    private function gpsToDecimal(array $parts, string $ref): ?float
    {
        if (count($parts) < 3) {
            return null;
        }

        [$deg, $min, $sec] = array_map(fn ($part) => $this->rationalToFloat($part), $parts);
        $decimal = $deg + $min / 60 + $sec / 3600;

        return in_array(strtoupper($ref), ['S', 'W']) ? -$decimal : $decimal;
    }

    private function rationalToFloat(string|int|float $value): float
    {
        if (is_string($value) && str_contains($value, '/')) {
            [$num, $den] = explode('/', $value, 2);
            return (float) $den === 0.0 ? 0.0 : (float) $num / (float) $den;
        }

        return (float) $value;
    }

    private function applyOrientation(\GdImage $image, string $path): \GdImage
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($path) : false;
        $orientation = is_array($exif) ? ($exif['Orientation'] ?? 1) : 1;

        $rotated = match ((int) $orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        if ($rotated) {
            imagedestroy($image);
            return $rotated;
        }

        return $image;
    }

    private function resize(\GdImage $image, int $maxDimension): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = $maxDimension / max($width, $height);

        if ($scale >= 1) {
            return $image;
        }

        $resized = imagescale($image, (int) round($width * $scale), (int) round($height * $scale));
        imagedestroy($image);

        return $resized;
    }
}
