<?php

namespace App\Services\Transaction;

use App\Models\CollectionVisit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

/**
 * PDF untuk kunjungan penagihan:
 * - Surat Perintah Kerja (SPK) yang diketik petugas, untuk dicetak & ditandatangani.
 * - Laporan gabungan kunjungan selesai: ringkasan + SPK bertanda tangan + foto kunjungan.
 */
class CollectionVisitPdfService
{
    public function letter(CollectionVisit $visit): string
    {
        $this->raiseLimits();
        $visit->loadMissing(['company', 'billing', 'vehicles.vehicle.vehicleType', 'vehicles.billingItem']);

        return Pdf::loadView('transaction.visits.pdf.letter', [
            'visit' => $visit,
            'logo' => $this->dataUri(public_path('images/logo-jr.png')),
        ])->setPaper('a4')->output();
    }

    public function report(CollectionVisit $visit): string
    {
        $this->raiseLimits();
        $visit->loadMissing([
            'company', 'billing', 'printedBy', 'letterCreatedBy', 'signedLetterUploadedBy', 'completedBy',
            'photos.uploadedBy', 'vehicles.vehicle.vehicleType', 'vehicles.updatedBy',
        ]);

        $data = [
            'visit' => $visit,
            'logo' => $this->dataUri(public_path('images/logo-jr.png')),
            'photos' => $visit->photos->map(fn ($photo) => [
                'model' => $photo,
                'src' => $this->dataUri(Storage::disk('local')->path($photo->displayPath())),
            ]),
            'signedImage' => null,
            'signedPdfNotice' => false,
        ];

        if (!$visit->signedLetterIsPdf()) {
            $data['signedImage'] = $visit->hasSignedLetter()
                ? $this->dataUri(Storage::disk('local')->path($visit->signed_letter_path))
                : null;

            return $this->render($data, ['summary', 'signed', 'photos']);
        }

        // SPK bertanda tangan berupa PDF: gabungkan halaman aslinya di antara ringkasan dan foto
        $signedPdf = Storage::disk('local')->get($visit->signed_letter_path);

        try {
            return $this->merge([
                $this->render($data, ['summary']),
                $signedPdf,
                $this->render($data, ['photos']),
            ]);
        } catch (\Throwable $e) {
            Log::warning("Gagal menggabungkan PDF SPK kunjungan {$visit->id}: {$e->getMessage()}");
            $data['signedPdfNotice'] = true;

            return $this->render($data, ['summary', 'signed', 'photos']);
        }
    }

    /**
     * @param  array<int, string>  $sections
     */
    private function render(array $data, array $sections): string
    {
        return Pdf::loadView('transaction.visits.pdf.report', $data + ['sections' => $sections])
            ->setPaper('a4')
            ->output();
    }

    /**
     * @param  array<int, string>  $documents  isi biner tiap PDF, berurutan
     */
    private function merge(array $documents): string
    {
        $pdf = new Fpdi();

        foreach ($documents as $document) {
            $pageCount = $pdf->setSourceFile(StreamReader::createByString($document));
            for ($page = 1; $page <= $pageCount; $page++) {
                $template = $pdf->importPage($page);
                $size = $pdf->getTemplateSize($template);
                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($template);
            }
        }

        return $pdf->Output('S');
    }

    /**
     * Perusahaan dengan ratusan kendaraan menghasilkan tabel panjang yang berat bagi dompdf.
     */
    private function raiseLimits(): void
    {
        $limit = ini_get('memory_limit');
        if (preg_match('/^(\d+)M$/i', $limit, $m) && (int) $m[1] < 1024) {
            ini_set('memory_limit', '1024M');
        }
        set_time_limit(300);
    }

    private function dataUri(string $path): ?string
    {
        if (!is_file($path)) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'image/jpeg';

        return "data:{$mime};base64," . base64_encode(file_get_contents($path));
    }
}
