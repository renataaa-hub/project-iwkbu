<?php

namespace Tests\Feature;

use App\Enums\BillingStatus;
use App\Enums\PaymentStatus;
use App\Enums\VisitVehicleRemark;
use App\Models\Billing;
use App\Models\Branch;
use App\Models\CollectionVisit;
use App\Models\Company;
use App\Models\DocumentUpload;
use App\Models\Payment;
use App\Models\Tariff;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Pengujian black box (BB-xx) lewat HTTP, dengan data dummy.
 *
 * Wajib dijalankan ke database PostgreSQL lokal khusus testing "iwkbu_blackbox":
 *   DB_CONNECTION=pgsql DB_DATABASE=iwkbu_blackbox php artisan test tests/Feature/BlackboxTest.php
 * Fitur reset memakai TRUNCATE PostgreSQL, sehingga tidak bisa diuji di SQLite.
 */
class BlackboxTest extends TestCase
{
    use RefreshDatabase;

    private const TEST_DB = 'iwkbu_blackbox';

    private User $superAdmin;
    private User $admin;
    private User $petugas;
    private User $finance;
    private Branch $branch;
    private VehicleType $type;
    private Tariff $tariff;

    protected function setUp(): void
    {
        // Pengaman: cek koneksi SEBELUM RefreshDatabase mengosongkan database.
        $connection = getenv('DB_CONNECTION') ?: ($_ENV['DB_CONNECTION'] ?? null);
        $database = getenv('DB_DATABASE') ?: ($_ENV['DB_DATABASE'] ?? null);
        if ($connection !== 'pgsql' || $database !== self::TEST_DB) {
            $this->markTestSkipped('Black box test hanya berjalan di database PostgreSQL lokal ' . self::TEST_DB . '.');
        }

        parent::setUp();

        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->assertSame(self::TEST_DB, DB::connection()->getDatabaseName());
        $this->assertContains(config('database.connections.pgsql.host'), ['127.0.0.1', 'localhost']);

        Storage::fake('local');
        Storage::fake('public');
        $this->seed(RolePermissionSeeder::class);

        $this->branch = Branch::create(['code' => 'CABANG_UJI', 'name' => 'CABANG UJI', 'is_active' => true]);
        $this->type = VehicleType::create(['code' => '0400', 'name' => 'ANGKUTAN PEDESAAN', 'is_active' => true]);
        $this->tariff = Tariff::create([
            'vehicle_type_id' => $this->type->id, 'code' => 'TRF-0400', 'name' => 'Tarif Angdes',
            'amount' => 25000, 'effective_date' => now()->subYear(), 'is_active' => true,
        ]);

        $this->superAdmin = $this->makeUser('super-admin', 'Super Admin Uji');
        $this->admin = $this->makeUser('admin', 'Admin Uji');
        $this->petugas = $this->makeUser('petugas', 'Petugas Uji', $this->branch->id);
        $this->finance = $this->makeUser('finance', 'Finance Uji');
    }

    // ---------------------------------------------------------------- helper

    private function makeUser(string $role, string $name, ?int $branchId = null): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'email' => Str::slug($name) . '@uji.test',
            'password' => Hash::make('Rahasia123'),
            'branch_id' => $branchId,
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function makeCompany(string $name = 'PO DUMMY SEJAHTERA'): Company
    {
        return Company::create(['code' => (string) random_int(1000000, 9999999), 'name' => $name, 'address' => 'Jl. Contoh', 'is_active' => true]);
    }

    private function makeVehicle(Company $company, string $plate, ?string $expiry = '2026-08-10'): Vehicle
    {
        return Vehicle::create([
            'company_id' => $company->id, 'branch_id' => $this->branch->id, 'vehicle_type_id' => $this->type->id,
            'tariff_id' => $this->tariff->id, 'plate_number' => $plate, 'expiry_date' => $expiry, 'is_active' => true,
        ]);
    }

    private function makeBilling(Company $company, float $total = 100000, BillingStatus $status = BillingStatus::UNPAID): Billing
    {
        return Billing::create([
            'company_id' => $company->id, 'billing_number' => 'INV-UJI-' . Str::random(6),
            'total_amount' => $total, 'paid_amount' => 0, 'outstanding_amount' => $total,
            'status' => $status, 'generated_at' => now(),
        ]);
    }

    private function payment(Billing $billing, int $amount, array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->petugas)->post(route('transaction.payments.store'), array_merge([
            'billing_id' => $billing->id,
            'payment_date' => now()->toDateString(),
            'amount' => $amount,
            'payment_method' => 'CASH',
        ], $extra));
    }

    private function verify(Payment $payment, string $decision, ?string $reason = null): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->finance)->post(route('transaction.payments.verify', $payment), array_filter([
            'decision' => $decision, 'rejection_reason' => $reason,
        ]));
    }

    private function dummyExcel(): UploadedFile
    {
        $sheet = (new Spreadsheet())->getActiveSheet();
        $sheet->fromArray([
            ['NO', 'NOMOR POLISI', 'STATUS KENDARAAN', 'KODE PO', 'NAMA PO', 'NAMA CABANG WILAYAH', 'FORMULA', 'TARIF',
                'JENIS KENDARAAN', 'TANGGAL TRANSAKSI TERAKHIR', 'LOKET', 'MULAI BERLAKU', 'AKHIR BERLAKU',
                'STATUS LUNAS IWKBU', 'JMLH BULAN MENUNGGAK', 'JMLH RP MENUNGGAK'],
            [1, 'N-1111-AA', 'OPERASI', '9000001', 'PO DUMMY EXCEL', 'CABANG MALANG', '', 25000, '0400 - ANGKUTAN PEDESAAN', '2026-01-10', 'LOKET MALANG', '2025-08-10', '2026-08-10', '', '', ''],
            [2, 'N-2222-AA', 'OPERASI', '9000001', 'PO DUMMY EXCEL', 'CABANG MALANG', '', 25000, '0400 - ANGKUTAN PEDESAAN', '2026-01-10', 'LOKET MALANG', '2025-10-05', '2026-10-05', '', '', ''],
            [3, 'N-3333-AA', 'OPERASI', '9000001', 'PO DUMMY EXCEL', 'CABANG MALANG', '', 25000, '0400 - ANGKUTAN PEDESAAN', '2026-01-10', 'LOKET MALANG', '2026-06-01', '2027-06-01', '', '', ''],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'bb') . '.xlsx';
        (new Xlsx($sheet->getParent()))->save($path);

        return new UploadedFile($path, 'Data Dummy.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    // ---------------------------------------------------------------- kasus

    public function test_bb02_unggah_selain_excel_dan_lebih_10mb_ditolak(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('master.documents.store'), ['file' => UploadedFile::fake()->create('data.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors(['file' => 'Format file yang didukung hanya Excel (.xlsx, .xls).']);

        $this->actingAs($this->superAdmin)
            ->post(route('master.documents.store'), ['file' => UploadedFile::fake()->create('data.csv', 10, 'text/csv')])
            ->assertSessionHasErrors(['file' => 'Format file yang didukung hanya Excel (.xlsx, .xls).']);

        $this->actingAs($this->superAdmin)
            ->post(route('master.documents.store'), ['file' => UploadedFile::fake()->create('besar.xlsx', 10241, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')])
            ->assertSessionHasErrors(['file' => 'Ukuran file maksimal adalah 10MB.']);

        $this->assertDatabaseCount('document_uploads', 0);
    }

    public function test_bb04_tagihan_baru_untuk_perusahaan_dengan_tagihan_aktif_ditolak(): void
    {
        $company = $this->makeCompany();
        $vehicle = $this->makeVehicle($company, 'N-4001-BB');
        $active = $this->makeBilling($company);

        $this->actingAs($this->admin)
            ->post(route('transaction.billings.store'), ['company_id' => $company->id, 'vehicle_ids' => [$vehicle->id]])
            ->assertRedirect()
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'masih memiliki tagihan yang belum lunas') && str_contains($m, $active->billing_number));

        $this->assertSame(1, Billing::where('company_id', $company->id)->count());
    }

    public function test_bb05_kirim_formulir_tagihan_dua_kali_hanya_satu_tersimpan(): void
    {
        $company = $this->makeCompany();
        $vehicle = $this->makeVehicle($company, 'N-5001-BB');
        $payload = ['company_id' => $company->id, 'vehicle_ids' => [$vehicle->id], '_idempotency_key' => (string) Str::uuid()];

        // Klik ganda: kunci idempotensi sama
        $first = $this->actingAs($this->admin)->post(route('transaction.billings.store'), $payload);
        $second = $this->actingAs($this->admin)->post(route('transaction.billings.store'), $payload);
        $first->assertRedirect();
        $second->assertRedirect($first->headers->get('Location'));
        $this->assertSame(1, Billing::where('company_id', $company->id)->count());

        // Kirim ulang tanpa kunci yang sama: ditolak aturan satu tagihan aktif
        $payload['_idempotency_key'] = (string) Str::uuid();
        $this->actingAs($this->admin)->post(route('transaction.billings.store'), $payload)
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'masih memiliki tagihan yang belum lunas'));
        $this->assertSame(1, Billing::where('company_id', $company->id)->count());
    }

    public function test_bb06a_batalkan_tagihan_dengan_pembayaran_terverifikasi_ditolak(): void
    {
        $billing = $this->makeBilling($this->makeCompany());
        $this->payment($billing, 40000)->assertSessionHasNoErrors();
        $this->verify(Payment::first(), 'approve');

        $this->actingAs($this->superAdmin)->delete(route('transaction.billings.destroy', $billing))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'riwayat pembayaran tidak dapat dibatalkan'));

        $this->assertSame(BillingStatus::PARTIAL, $billing->fresh()->status);
    }

    public function test_bb06b_batalkan_tagihan_dengan_pembayaran_menunggu_verifikasi_ditolak(): void
    {
        $billing = $this->makeBilling($this->makeCompany());
        $this->payment($billing, 40000)->assertSessionHasNoErrors();
        $this->assertSame(PaymentStatus::PENDING, Payment::first()->status);

        $response = $this->actingAs($this->superAdmin)->delete(route('transaction.billings.destroy', $billing));

        fwrite(STDERR, "\n[BB-06b] flash success=" . var_export(session('success'), true)
            . ' error=' . var_export(session('error'), true)
            . ' status tagihan=' . $billing->fresh()->status->value . "\n");

        $response->assertSessionHas('error', fn ($m) => str_contains($m, 'pembayaran menunggu verifikasi tidak dapat dibatalkan'));
        $this->assertSame(BillingStatus::UNPAID, $billing->fresh()->status);
    }

    public function test_bb07_cetak_surat_penagihan_data_terisi_dan_masuk_on_going(): void
    {
        $company = $this->makeCompany('PO SURAT UJI');
        $this->makeVehicle($company, 'N-7001-BB', '2026-08-10');
        $this->makeVehicle($company, 'N-7002-BB', '2026-10-05');
        $this->actingAs($this->admin)->post(route('transaction.billings.store'), [
            'company_id' => $company->id, 'vehicle_ids' => Vehicle::pluck('id')->all(),
        ]);
        $billing = Billing::firstOrFail();

        $this->actingAs($this->petugas)->get(route('transaction.billings.show', $billing))
            ->assertOk()
            ->assertSee('PO SURAT UJI')->assertSee($billing->billing_number)
            ->assertSee('N-7001-BB')->assertSee('N-7002-BB')
            ->assertSee(number_format((float) $billing->total_amount, 0, ',', '.'))
            ->assertSee('id="editModeBtn"', false)->assertSee('id="printArea"', false);

        $this->actingAs($this->petugas)->postJson(route('transaction.billings.print', $billing))
            ->assertOk()->assertJsonPath('message', 'Tagihan dipindahkan ke tab On Going.');

        $visit = CollectionVisit::where('billing_id', $billing->id)->firstOrFail();
        $this->assertTrue($visit->isOngoing());
    }

    public function test_bb08_verifikasi_kurang_sama_lebih_dari_sisa_tagihan(): void
    {
        $billing = $this->makeBilling($this->makeCompany(), 100000);

        // Kurang dari sisa -> Bayar Sebagian
        $this->payment($billing, 40000);
        $this->verify(Payment::latest('id')->first(), 'approve');
        $billing->refresh();
        $this->assertSame(BillingStatus::PARTIAL, $billing->status);
        $this->assertEquals(60000, $billing->outstanding_amount);

        // Sama dengan sisa -> Lunas
        $this->payment($billing, 60000);
        $this->verify(Payment::latest('id')->first(), 'approve');
        $billing->refresh();
        $this->assertSame(BillingStatus::PAID, $billing->status);
        $this->assertEquals(0, $billing->outstanding_amount);

        // Lebih dari sisa saat dicatat -> ditolak
        $other = $this->makeBilling($this->makeCompany('PO KEDUA'), 100000);
        $this->payment($other, 150000)->assertSessionHas('error', fn ($m) => str_contains($m, 'tidak boleh melebihi sisa tagihan'));
        $this->assertSame(0, Payment::where('billing_id', $other->id)->count());

        // Lebih dari sisa saat diverifikasi (dua pembayaran menunggu, total melebihi) -> ditolak
        $this->payment($other, 70000);
        $this->payment($other, 70000);
        [$p1, $p2] = Payment::where('billing_id', $other->id)->orderBy('id')->get()->all();
        $this->verify($p1, 'approve');
        $this->verify($p2, 'approve')->assertSessionHas('error', fn ($m) => str_contains($m, 'melebihi sisa tagihan'));
        $this->assertSame(PaymentStatus::PENDING, $p2->fresh()->status);
        $this->assertEquals(30000, $other->fresh()->outstanding_amount);
    }

    public function test_bb09_bukti_bayar_lebih_5mb_dan_format_lain_ditolak(): void
    {
        $billing = $this->makeBilling($this->makeCompany());

        $this->payment($billing, 10000, ['proof_file' => UploadedFile::fake()->create('bukti.jpg', 5121, 'image/jpeg')])
            ->assertSessionHasErrors('proof_file');
        $this->payment($billing, 10000, ['proof_file' => UploadedFile::fake()->create('bukti.gif', 50, 'image/gif')])
            ->assertSessionHasErrors('proof_file');
        $this->payment($billing, 10000, ['proof_file' => UploadedFile::fake()->create('bukti.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')])
            ->assertSessionHasErrors('proof_file');

        $this->assertDatabaseCount('payments', 0);

        // Pembanding: JPG, PNG, PDF <= 5 MB diterima
        foreach (['bukti.jpg' => 'image/jpeg', 'bukti.png' => 'image/png', 'bukti.pdf' => 'application/pdf'] as $name => $mime) {
            $this->payment($billing, 1000, ['proof_file' => UploadedFile::fake()->create($name, 5000, $mime)])->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('payments', 3);
    }

    public function test_bb10_finance_menolak_pembayaran_dengan_alasan(): void
    {
        $billing = $this->makeBilling($this->makeCompany(), 100000);
        $this->payment($billing, 50000);
        $payment = Payment::firstOrFail();

        $this->verify($payment, 'reject')->assertSessionHasErrors(['rejection_reason' => 'Alasan penolakan wajib diisi.']);
        $this->assertSame(PaymentStatus::PENDING, $payment->fresh()->status);

        $this->verify($payment, 'reject', 'Nominal di bukti transfer tidak sesuai')->assertSessionHas('success', 'Pembayaran ditolak.');

        $this->assertSame(PaymentStatus::REJECTED, $payment->fresh()->status);
        $this->assertDatabaseHas('payment_verifications', [
            'payment_id' => $payment->id, 'status' => PaymentStatus::REJECTED->value,
            'rejection_reason' => 'Nominal di bukti transfer tidak sesuai',
        ]);
        $billing->refresh();
        $this->assertEquals(100000, $billing->outstanding_amount);
        $this->assertEquals(0, $billing->paid_amount);
        $this->assertSame(BillingStatus::UNPAID, $billing->status);
    }

    public function test_bb15_petugas_daftar_ditolak_sebelum_aktif_berhasil_sesudahnya(): void
    {
        $this->post(route('register'), [
            'name' => 'Rina Petugas Baru', 'email' => 'rina.baru@uji.test', 'branch_id' => $this->branch->id,
            'password' => 'Petugas123', 'password_confirmation' => 'Petugas123',
        ])->assertRedirect(route('login'))->assertSessionHas('status', fn ($m) => str_contains($m, 'disetujui Super Admin'));

        $user = User::where('email', 'rina.baru@uji.test')->firstOrFail();
        $this->assertFalse((bool) $user->is_active);
        $this->assertTrue($user->hasRole('petugas'));

        $this->post(route('login'), ['email' => 'rina.baru@uji.test', 'password' => 'Petugas123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->superAdmin)->patch(route('setting.users.activate', $user))->assertSessionHas('success');
        $this->assertTrue((bool) $user->fresh()->is_active);
        auth()->guard('web')->logout();
        $this->flushSession();

        $this->post(route('login'), ['email' => 'rina.baru@uji.test', 'password' => 'Petugas123'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_bb19_keterangan_rusak_sementara_tersimpan_dan_terhitung_di_dashboard(): void
    {
        $company = $this->makeCompany('PO KETERANGAN');
        $vehicle = $this->makeVehicle($company, 'N-1901-BB');
        $this->actingAs($this->admin)->post(route('transaction.billings.store'), ['company_id' => $company->id, 'vehicle_ids' => [$vehicle->id]]);
        $billing = Billing::firstOrFail();
        $this->actingAs($this->petugas)->postJson(route('transaction.billings.print', $billing))->assertOk();
        $visit = CollectionVisit::firstOrFail();
        $item = $visit->vehicles()->firstOrFail();

        $this->actingAs($this->petugas)->patchJson(route('transaction.visits.vehicles.update', [$visit, $item]), [
            'remark' => VisitVehicleRemark::RUSAK_SEMENTARA->value,
        ])->assertOk()->assertJson(['remarked' => 1]);
        $this->assertSame(VisitVehicleRemark::RUSAK_SEMENTARA, $item->fresh()->remark);

        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('insight', fn ($i) => $i['remarks']->firstWhere('remark', 'RUSAK_SEMENTARA')?->total == 1)
            ->assertSee('Rusak Sementara');
    }

    public function test_bb21_catat_pembayaran_kendaraan_akhir_berlaku_tidak_berubah(): void
    {
        $vehicle = $this->makeVehicle($this->makeCompany(), 'N-2101-BB', '2026-08-10');

        $this->actingAs($this->petugas)->post(route('transaction.rekap-pembayaran.store'), [
            'vehicle_id' => $vehicle->id, 'payment_date' => now()->toDateString(), 'amount' => 125000,
            'proof_file' => UploadedFile::fake()->image('bukti.jpg'), 'notes' => 'Bayar tunai di loket',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertDatabaseHas('vehicle_payments', ['vehicle_id' => $vehicle->id, 'amount' => 125000]);
        $this->assertSame('2026-08-10', $vehicle->fresh()->expiry_date->toDateString());
        $this->assertFalse($vehicle->fresh()->isPaidOff());
    }

    public function test_bb22_tambah_ubah_hapus_data_master(): void
    {
        $as = $this->actingAs($this->superAdmin);

        $as->post(route('master.branches.store'), ['code' => 'CBG_BARU', 'name' => 'CABANG BARU', 'is_active' => 1])->assertSessionHas('success');
        $branch = Branch::where('code', 'CBG_BARU')->firstOrFail();
        $as->put(route('master.branches.update', $branch), ['code' => 'CBG_BARU', 'name' => 'CABANG BARU EDIT', 'is_active' => 1])->assertSessionHas('success');

        $as->post(route('master.companies.store'), ['code' => '7777777', 'name' => 'PO BARU', 'address' => 'Jl. Dummy 1', 'is_active' => 1])->assertSessionHas('success');
        $company = Company::where('code', '7777777')->firstOrFail();
        $as->put(route('master.companies.update', $company), ['code' => '7777777', 'name' => 'PO BARU EDIT', 'address' => 'Jl. Dummy 2', 'is_active' => 1])->assertSessionHas('success');

        $as->post(route('master.vehicle-types.store'), ['code' => '0999', 'name' => 'BUS UJI', 'is_active' => 1])->assertSessionHas('success');
        $type = VehicleType::where('code', '0999')->firstOrFail();
        $as->put(route('master.vehicle-types.update', $type), ['code' => '0999', 'name' => 'BUS UJI EDIT', 'is_active' => 1])->assertSessionHas('success');

        $as->post(route('master.tariffs.store'), ['vehicle_type_id' => $type->id, 'code' => 'TRF-0999', 'name' => 'Tarif Bus', 'amount' => 50000, 'effective_date' => '2026-01-01', 'is_active' => 1])->assertSessionHas('success');
        $tariff = Tariff::where('code', 'TRF-0999')->firstOrFail();
        $as->put(route('master.tariffs.update', $tariff), ['vehicle_type_id' => $type->id, 'code' => 'TRF-0999', 'name' => 'Tarif Bus', 'amount' => 60000, 'effective_date' => '2026-01-01', 'is_active' => 1])->assertSessionHas('success');

        $vehicleData = ['company_id' => $company->id, 'vehicle_type_id' => $type->id, 'tariff_id' => $tariff->id, 'branch_id' => $branch->id, 'plate_number' => 'L-9999-ZZ', 'expiry_date' => '2026-09-01', 'is_active' => 1];
        $as->post(route('master.vehicles.store'), $vehicleData)->assertSessionHas('success');
        $vehicle = Vehicle::where('plate_number', 'L-9999-ZZ')->firstOrFail();
        $as->put(route('master.vehicles.update', $vehicle), ['plate_number' => 'L-9999-ZY', 'route' => 'MALANG - BATU'] + $vehicleData)->assertSessionHas('success');

        $this->assertSame('CABANG BARU EDIT', $branch->fresh()->name);
        $this->assertSame('PO BARU EDIT', $company->fresh()->name);
        $this->assertSame('BUS UJI EDIT', $type->fresh()->name);
        $this->assertEquals(60000, $tariff->fresh()->amount);
        $this->assertSame('L-9999-ZY', $vehicle->fresh()->plate_number);

        $as->delete(route('master.vehicles.destroy', $vehicle))->assertSessionHas('success');
        $as->delete(route('master.tariffs.destroy', $tariff))->assertSessionHas('success');
        $as->delete(route('master.vehicle-types.destroy', $type))->assertSessionHas('success');
        $as->delete(route('master.companies.destroy', $company))->assertSessionHas('success');
        $as->delete(route('master.branches.destroy', $branch))->assertSessionHas('success');

        foreach ([$vehicle, $tariff, $type, $company, $branch] as $model) {
            $this->assertSoftDeleted($model);
        }
    }

    public function test_bb23_pengguna_dinonaktifkan_langsung_keluar_dari_sesi(): void
    {
        $this->actingAs($this->petugas)->get(route('dashboard'))->assertOk();

        $this->actingAs($this->superAdmin)->put(route('setting.users.update', $this->petugas), [
            'name' => $this->petugas->name, 'email' => $this->petugas->email, 'branch_id' => $this->branch->id,
            'roles' => ['petugas'], 'is_active' => 0,
        ])->assertSessionHas('success');
        $this->assertFalse((bool) $this->petugas->fresh()->is_active);

        // Request berikutnya dari sesi petugas (data akun dibaca ulang seperti pada sesi nyata)
        $this->actingAs($this->petugas->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_bb24_reset_data_super_admin_dan_peran_lain_ditolak(): void
    {
        $company = $this->makeCompany();
        $vehicle = $this->makeVehicle($company, 'N-2401-BB');
        $billing = $this->makeBilling($company);
        $billing->items()->create(['vehicle_id' => $vehicle->id, 'plate_number' => $vehicle->plate_number, 'tariff_amount' => 100000, 'status' => 'active']);
        $this->payment($billing, 10000);
        $this->actingAs($this->petugas)->postJson(route('transaction.billings.print', $billing))->assertOk();
        DocumentUpload::create(['original_filename' => 'dummy.xlsx', 'stored_filename' => 'dummy.xlsx', 'file_path' => 'documents/dummy.xlsx', 'file_size' => 1, 'status' => 'COMPLETED', 'user_id' => $this->superAdmin->id]);
        Storage::disk('local')->put('visits/1/foto.jpg', 'x');
        Storage::disk('local')->put('documents/dummy.xlsx', 'x');
        Storage::disk('local')->put('payments/bukti.jpg', 'x');
        $usersBefore = User::count();

        $tables = ['companies', 'vehicles', 'vehicle_types', 'tariffs', 'branches', 'billings', 'billing_items',
            'payments', 'collection_visits', 'collection_visit_vehicles', 'document_uploads', 'counters'];

        // Peran lain ditolak dan data tetap ada
        foreach ([$this->admin, $this->finance, $this->petugas] as $user) {
            $this->actingAs($user)->post(route('master.documents.reset'))->assertForbidden();
        }
        $this->assertSame(1, Company::count());
        $this->assertSame(1, Payment::count());

        // Super Admin mereset
        $this->actingAs($this->superAdmin)->post(route('master.documents.reset'))
            ->assertRedirect(route('master.documents.index'))
            ->assertSessionHas('success', 'Seluruh data operasional berhasil di-reset menjadi 0.');

        $counts = collect($tables)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()]);
        fwrite(STDERR, "\n[BB-24] sesudah reset: " . json_encode($counts) . ' users=' . User::count()
            . ' roles=' . DB::table('roles')->count() . ' permissions=' . DB::table('permissions')->count()
            . ' file visits=' . var_export(Storage::disk('local')->exists('visits/1/foto.jpg'), true)
            . ' documents=' . var_export(Storage::disk('local')->exists('documents/dummy.xlsx'), true)
            . ' payments=' . var_export(Storage::disk('local')->exists('payments/bukti.jpg'), true) . "\n");

        foreach ($counts as $table => $count) {
            $this->assertSame(0, $count, "Tabel {$table} belum kosong");
        }
        $this->assertSame($usersBefore, User::count());
        $this->assertNull($this->petugas->fresh()->branch_id);
        $this->assertTrue($this->superAdmin->fresh()->hasRole('super-admin'));
        $this->assertFalse(Storage::disk('local')->exists('visits/1/foto.jpg'));
    }

    public function test_bb25_ganti_sandi_lama_salah_lalu_benar(): void
    {
        $this->actingAs($this->petugas)->from(route('profile.edit'))->put(route('password.update'), [
            'current_password' => 'SalahSekali1', 'password' => 'SandiBaru456', 'password_confirmation' => 'SandiBaru456',
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->assertTrue(Hash::check('Rahasia123', $this->petugas->fresh()->password));

        $this->actingAs($this->petugas)->from(route('profile.edit'))->put(route('password.update'), [
            'current_password' => 'Rahasia123', 'password' => 'SandiBaru456', 'password_confirmation' => 'SandiBaru456',
        ])->assertSessionHasNoErrors();

        auth()->guard('web')->logout();
        $this->flushSession();
        $this->post(route('login'), ['email' => $this->petugas->email, 'password' => 'Rahasia123'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post(route('login'), ['email' => $this->petugas->email, 'password' => 'SandiBaru456'])->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($this->petugas->fresh());
    }

    public function test_pertanyaan1_tagihan_otomatis_setelah_excel_dieksekusi(): void
    {
        $this->actingAs($this->superAdmin)->post(route('master.documents.store'), ['file' => $this->dummyExcel()])->assertSessionHasNoErrors();
        $document = DocumentUpload::firstOrFail();
        $this->assertSame('COMPLETED', $document->fresh()->status->value);
        $this->assertSame(0, Billing::count());

        $this->actingAs($this->superAdmin)->post(route('master.documents.execute', $document))->assertSessionHas('success');

        $company = Company::where('code', '9000001')->firstOrFail();
        $billings = Billing::where('company_id', $company->id)->with('items')->get();
        $expected = (Vehicle::monthsOverdue('2026-08-10') + Vehicle::monthsOverdue('2026-10-05')) * 25000;
        fwrite(STDERR, "\n[Pertanyaan 1] tagihan=" . $billings->count() . ' item=' . $billings->first()?->items->pluck('plate_number')->join(',')
            . ' total=' . $billings->first()?->total_amount . ' harapan=' . $expected . "\n");

        $this->assertCount(1, $billings);
        $this->assertEqualsCanonicalizing(['N-1111-AA', 'N-2222-AA'], $billings->first()->items->pluck('plate_number')->all());
        $this->assertEquals($expected, $billings->first()->total_amount);
        $this->assertSame($this->superAdmin->id, $billings->first()->generated_by);
    }

    public function test_tagihan_otomatis_tetap_terbentuk_tanpa_akun_ber_id_1(): void
    {
        // Pastikan akun ber-ID 1 tidak ada (dihapus permanen), dengan Super Admin lain tetap tersedia
        $this->makeUser('super-admin', 'Super Admin Dua');
        User::whereKey(1)->get()->each->forceDelete();
        $this->assertNull(User::withTrashed()->find(1));
        $expected = User::role('super-admin')->orderBy('id')->value('id');
        $company = $this->makeCompany('PO TANPA ID SATU');
        $this->makeVehicle($company, 'N-0101-BB', '2026-08-10');

        $this->artisan('migrate:billings')->assertSuccessful();

        $billing = Billing::where('company_id', $company->id)->firstOrFail();
        $this->assertSame($expected, $billing->generated_by);
    }
}
