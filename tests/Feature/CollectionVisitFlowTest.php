<?php

namespace Tests\Feature;

use App\Enums\BillingStatus;
use App\Enums\CollectionVisitStatus;
use App\Enums\VisitVehicleRemark;
use App\Models\Billing;
use App\Models\Branch;
use App\Models\CollectionVisit;
use App\Models\Company;
use App\Models\Tariff;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CollectionVisitFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $petugas;
    private User $finance;
    private Billing $billing;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);

        $this->petugas = User::factory()->create(['name' => 'Budi Petugas']);
        $this->petugas->assignRole('petugas');
        $this->finance = User::factory()->create();
        $this->finance->assignRole('finance');

        $company = Company::create(['code' => '5012029', 'name' => 'PO HARAPAN JAYA', 'is_active' => true]);
        $branch = Branch::create(['code' => 'CABANG_MALANG', 'name' => 'CABANG MALANG', 'is_active' => true]);
        $type = VehicleType::create(['code' => '0400', 'name' => 'ANGKUTAN PEDESAAN', 'is_active' => true]);
        $tariff = Tariff::create(['vehicle_type_id' => $type->id, 'code' => 'TRF-0400', 'name' => 'Tarif', 'amount' => 25000, 'effective_date' => now(), 'is_active' => true]);

        $this->billing = Billing::create([
            'company_id' => $company->id,
            'billing_number' => 'INV-202610-0001',
            'total_amount' => 50000,
            'paid_amount' => 0,
            'outstanding_amount' => 50000,
            'status' => BillingStatus::UNPAID,
            'generated_at' => now(),
        ]);

        foreach (['N-7768-UT', 'N-1234-AB'] as $plate) {
            $vehicle = Vehicle::create([
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'vehicle_type_id' => $type->id,
                'tariff_id' => $tariff->id,
                'plate_number' => $plate,
                'is_active' => true,
            ]);
            $this->billing->items()->create([
                'vehicle_id' => $vehicle->id,
                'plate_number' => $plate,
                'tariff_amount' => 25000,
                'status' => 'active',
            ]);
        }
    }

    public function test_printing_a_billing_moves_it_to_ongoing_and_out_of_the_unpaid_list(): void
    {
        $this->actingAs($this->petugas)
            ->postJson(route('transaction.billings.print', $this->billing))
            ->assertOk()
            ->assertJsonStructure(['redirect']);

        $visit = CollectionVisit::firstOrFail();
        $this->assertSame(CollectionVisitStatus::ONGOING, $visit->status);
        $this->assertSame(2, $visit->vehicles()->count());

        // Mencetak ulang tidak membuat kunjungan baru
        $this->actingAs($this->petugas)->postJson(route('transaction.billings.print', $this->billing))->assertOk();
        $this->assertSame(1, CollectionVisit::count());

        $unpaid = $this->actingAs($this->petugas)
            ->getJson(route('transaction.billings.index', ['status' => 'UNPAID', 'draw' => 1, 'start' => 0, 'length' => 10]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json('recordsFiltered');
        $this->assertSame(0, $unpaid);
    }

    public function test_finance_cannot_open_ongoing_but_can_open_completed(): void
    {
        $this->actingAs($this->finance)->get(route('transaction.visits.ongoing'))->assertForbidden();
        $this->actingAs($this->finance)->get(route('transaction.visits.completed'))->assertOk();
        $this->actingAs($this->finance)->postJson(route('transaction.billings.print', $this->billing))->assertForbidden();
    }

    public function test_full_visit_flow_until_completed_and_combined_pdf(): void
    {
        $this->actingAs($this->petugas)->postJson(route('transaction.billings.print', $this->billing));
        $visit = CollectionVisit::firstOrFail();

        $this->actingAs($this->petugas)->get(route('transaction.visits.show', $visit))->assertOk()->assertSee('N-7768-UT');

        // Belum bisa selesai tanpa SPK, SPK bertanda tangan, dan foto
        $this->actingAs($this->petugas)->post(route('transaction.visits.complete', $visit))->assertSessionHas('error');
        $this->assertTrue($visit->fresh()->isOngoing());

        // 1. Ketik SPK & cetak PDF
        $this->actingAs($this->petugas)->get(route('transaction.visits.letter.edit', $visit))->assertOk();
        $this->actingAs($this->petugas)->put(route('transaction.visits.letter.update', $visit), [
            'letter_number' => '001/SPK-IWKBU/JR-JATIM/X/2026',
            'letter_date' => '2026-10-28',
            'visit_date' => '2026-10-29',
            'officers' => [['name' => 'Budi Petugas', 'nip' => '12345', 'position' => 'Petugas Penagihan']],
            'signer_name' => 'Ir. Kepala Bagian',
            'signer_position' => 'Kepala Bagian Operasional',
        ])->assertRedirect(route('transaction.visits.show', $visit));

        $letter = $this->actingAs($this->petugas)->get(route('transaction.visits.letter.pdf', $visit))->assertOk();
        $this->assertSame('application/pdf', $letter->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $letter->getContent());

        // 2. Unggah SPK bertanda tangan (PDF) — akan digabung ke laporan
        $signedPdf = Pdf::loadHTML('<h1>SPK bertanda tangan</h1>')->output();
        $this->actingAs($this->petugas)->post(route('transaction.visits.signed-letter.store', $visit), [
            'signed_letter' => UploadedFile::fake()->createWithContent('spk-ttd.pdf', $signedPdf),
        ])->assertSessionHas('success');

        // 3. Foto tanpa GPS di EXIF memakai lokasi perangkat dan diberi cap
        $this->actingAs($this->petugas)->post(route('transaction.visits.photos.store', $visit), [
            'photo' => UploadedFile::fake()->image('kunjungan.jpg', 1200, 900),
            'latitude' => -7.9666,
            'longitude' => 112.6326,
            'accuracy' => 12,
            'caption' => 'Kantor PO',
        ])->assertSessionHas('success');

        $photo = $visit->photos()->firstOrFail();
        $this->assertSame('BROWSER', $photo->location_source);
        Storage::disk('local')->assertExists($photo->stamped_path);

        // Foto tanpa lokasi sama sekali ditolak
        $this->actingAs($this->petugas)->post(route('transaction.visits.photos.store', $visit), [
            'photo' => UploadedFile::fake()->image('tanpa-lokasi.jpg'),
        ])->assertSessionHas('error');
        $this->assertSame(1, $visit->photos()->count());

        // 4. Keterangan kendaraan
        $item = $visit->vehicles()->firstOrFail();
        $this->actingAs($this->petugas)->patchJson(route('transaction.visits.vehicles.update', [$visit, $item]), [
            'remark' => VisitVehicleRemark::RUSAK_SEMENTARA->value,
            'notes' => 'Di bengkel',
        ])->assertOk()->assertJson(['remarked' => 1]);

        // 5. Selesai
        $this->actingAs($this->petugas)->post(route('transaction.visits.complete', $visit), [
            'completion_notes' => 'Diterima bagian keuangan.',
        ])->assertRedirect(route('transaction.visits.completed'));

        $visit->refresh();
        $this->assertSame(CollectionVisitStatus::COMPLETED, $visit->status);

        // Data selesai tidak bisa diubah lagi
        $this->actingAs($this->petugas)->patchJson(route('transaction.visits.vehicles.update', [$visit, $item]), ['remark' => null])->assertStatus(422);

        // Semua role bisa melihat & mengunduh PDF gabungan
        $this->actingAs($this->finance)->get(route('transaction.visits.show', $visit))->assertOk()->assertSee('Rusak Sementara');
        // PDF SPK bertanda tangan harus tergabung, bukan diganti halaman pemberitahuan
        Log::spy();
        $report = $this->actingAs($this->finance)->get(route('transaction.visits.report', $visit))->assertOk();
        Log::shouldNotHaveReceived('warning');
        $this->assertStringContainsString('FPDF', $report->getContent());
        $this->assertStringStartsWith('%PDF', $report->getContent());
        $this->assertGreaterThanOrEqual(3, preg_match_all('/\/Type\s*\/Page[^s]/', $report->getContent()));
    }
}
