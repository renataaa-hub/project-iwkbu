<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private User $admin;
    private User $petugas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->superAdmin = User::factory()->create(['is_active' => true]);
        $this->superAdmin->assignRole('super-admin');
        $this->admin = User::factory()->create(['is_active' => true]);
        $this->admin->assignRole('admin');
        $this->petugas = User::factory()->create(['is_active' => true]);
        $this->petugas->assignRole('petugas');
    }

    public function test_petugas_cannot_reach_admin_actions(): void
    {
        $branch = Branch::create(['code' => 'A', 'name' => 'CABANG A', 'is_active' => true]);
        $this->actingAs($this->petugas);

        $this->get(route('setting.users.index'))->assertForbidden();
        $this->get(route('setting.roles.index'))->assertForbidden();
        $this->delete(route('setting.users.destroy', $this->admin))->assertForbidden();
        $this->delete(route('master.branches.destroy', $branch))->assertForbidden();
        $this->get(route('master.documents.index'))->assertForbidden();
        $this->post(route('master.documents.reset'))->assertForbidden();
        $this->get(route('transaction.payments.index'))->assertOk();
        $this->assertModelExists($branch);
    }

    public function test_only_super_admin_can_reset_data(): void
    {
        $this->actingAs($this->admin)->post(route('master.documents.reset'))->assertForbidden();
    }

    public function test_admin_cannot_assign_roles_or_touch_super_admin(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('setting.users.store'), [
            'name' => 'User Baru', 'email' => 'baru@example.com', 'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123', 'roles' => ['super-admin'], 'is_active' => 1,
        ])->assertRedirect();
        $this->assertSame(['petugas'], User::where('email', 'baru@example.com')->first()->getRoleNames()->all());

        $this->put(route('setting.users.update', $this->petugas), [
            'name' => $this->petugas->name, 'email' => $this->petugas->email, 'roles' => ['admin'], 'is_active' => 1,
        ])->assertRedirect();
        $this->assertSame(['petugas'], $this->petugas->fresh()->getRoleNames()->all());

        $this->put(route('setting.users.update', $this->superAdmin), [
            'name' => 'Diambil Alih', 'email' => $this->superAdmin->email, 'password' => 'baru12345',
            'password_confirmation' => 'baru12345', 'is_active' => 1,
        ])->assertSessionHas('error');
        $this->assertNotSame('Diambil Alih', $this->superAdmin->fresh()->name);
    }

    public function test_super_admin_can_change_role_and_activate(): void
    {
        $pending = User::factory()->create(['is_active' => false]);
        $pending->assignRole('petugas');
        $this->actingAs($this->superAdmin);

        $this->patch(route('setting.users.activate', $pending))->assertRedirect();
        $this->assertTrue($pending->fresh()->is_active);

        $this->put(route('setting.users.update', $pending), [
            'name' => $pending->name, 'email' => $pending->email, 'roles' => ['finance'], 'is_active' => 1,
        ])->assertRedirect();
        $this->assertSame(['finance'], $pending->fresh()->getRoleNames()->all());
    }

    public function test_deactivated_user_is_logged_out(): void
    {
        $this->actingAs($this->petugas);
        $this->petugas->update(['is_active' => false]);

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_duplicate_submission_with_same_key_is_processed_once(): void
    {
        $this->actingAs($this->superAdmin);
        $payload = ['code' => 'DUP', 'name' => 'CABANG DUPLIKAT', 'is_active' => 1, '_idempotency_key' => 'k-1234567890abcdef'];

        $first = $this->post(route('master.branches.store'), $payload);
        $second = $this->post(route('master.branches.store'), $payload);

        $this->assertSame(1, Branch::where('code', 'DUP')->count());
        $second->assertRedirect($first->headers->get('Location'));

        // Kunci berbeda = kiriman baru (ditolak validasi karena kode sudah dipakai, bukan diabaikan)
        $this->post(route('master.branches.store'), ['_idempotency_key' => 'k-other-1234567890'] + $payload)
            ->assertSessionHasErrors('code');
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
