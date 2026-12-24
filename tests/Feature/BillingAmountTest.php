<?php

namespace Tests\Feature;

use App\Models\Billing;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Tariff;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Tagihan yang dibuat manual (menu Buat Tagihan) harus sama dengan pratinjau di form:
 * bulan menunggak x tarif, minimal 1 bulan per kendaraan.
 */
class BillingAmountTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_manual_billing_is_months_overdue_times_tariff(): void
    {
        Carbon::setTestNow('2026-12-25 10:00:00');
        $this->seed(RolePermissionSeeder::class);
        $petugas = User::factory()->create();
        $petugas->assignRole('petugas');

        $company = Company::create(['code' => 'PO-1', 'name' => 'PO UJI', 'is_active' => true]);
        $branch = Branch::create(['code' => 'CABANG_MALANG', 'name' => 'CABANG MALANG', 'is_active' => true]);
        $type = VehicleType::create(['code' => 'MPU', 'name' => 'MPU', 'is_active' => true]);
        $tariff = Tariff::create(['vehicle_type_id' => $type->id, 'code' => 'TRF-MPU', 'name' => 'Tarif MPU', 'amount' => 15000, 'effective_date' => now(), 'is_active' => true]);

        $vehicles = collect([
            ['N 1 A', '2026-08-25'], // 4 bulan penuh + bulan berjalan = 5
            ['N 2 A', '2026-12-24'], // lewat 1 hari = 1
        ])->map(fn ($v) => Vehicle::create([
            'company_id' => $company->id, 'branch_id' => $branch->id, 'vehicle_type_id' => $type->id,
            'tariff_id' => $tariff->id, 'plate_number' => $v[0], 'expiry_date' => $v[1], 'is_active' => true,
        ]));

        // Pratinjau di form
        $preview = $this->actingAs($petugas)
            ->getJson(route('transaction.billings.get_vehicles', ['company_id' => $company->id]))
            ->assertOk()->json();
        $this->assertEquals([75000, 15000], array_column($preview, 'tariff_amount'));

        // Tagihan yang tersimpan harus sama dengan pratinjau
        $this->actingAs($petugas)->post(route('transaction.billings.store'), [
            'company_id' => $company->id,
            'vehicle_ids' => $vehicles->pluck('id')->all(),
        ])->assertRedirect();

        $billing = Billing::with('items')->sole();
        $this->assertEquals(90000, (float) $billing->total_amount);
        $this->assertEquals(90000, (float) $billing->outstanding_amount);
        $this->assertEqualsCanonicalizing([75000, 15000], $billing->items->pluck('tariff_amount')->map(fn ($a) => (float) $a)->all());
    }

    public function test_app_uses_wib_so_today_changes_at_midnight_jakarta(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        // 23 Des 2026 pukul 18.00 UTC = 24 Des 01.00 WIB: kendaraan yang habis 23 Des sudah menunggak
        Carbon::setTestNow(Carbon::parse('2026-12-23 18:00:00', 'UTC')->timezone('Asia/Jakarta'));
        $this->assertSame('2026-12-24', today()->toDateString());
        $this->assertSame(1, Vehicle::monthsOverdue('2026-12-23'));
        $this->assertSame(0, Vehicle::monthsOverdue('2026-12-24'));
    }
}
