<?php

namespace Tests\Feature\Auth;

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->branch = Branch::create(['code' => 'CABANG_MALANG', 'name' => 'CABANG MALANG', 'is_active' => true]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'email' => 'Budi@Example.com',
            'branch_id' => $this->branch->id,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $overrides);
    }

    public function test_registration_screen_lists_branches(): void
    {
        $this->get('/register')->assertOk()->assertSee('CABANG MALANG');
    }

    public function test_registered_user_is_inactive_petugas_until_activated(): void
    {
        $this->post('/register', $this->payload())
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertGuest();
        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertFalse($user->is_active);
        $this->assertSame($this->branch->id, $user->branch_id);
        $this->assertSame(['petugas'], $user->getRoleNames()->all());

        // Belum diaktifkan: login ditolak
        $this->post('/login', ['email' => 'budi@example.com', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $user->update(['is_active' => true]);
        $this->post('/login', ['email' => 'budi@example.com', 'password' => 'rahasia123'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_cannot_choose_role_or_inactive_branch(): void
    {
        $closed = Branch::create(['code' => 'TUTUP', 'name' => 'CABANG TUTUP', 'is_active' => false]);

        $this->post('/register', $this->payload(['branch_id' => $closed->id]))->assertSessionHasErrors('branch_id');

        $this->post('/register', $this->payload(['roles' => ['super-admin'], 'is_active' => 1]));
        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertSame(['petugas'], $user->getRoleNames()->all());
        $this->assertFalse($user->is_active);
    }

    public function test_registration_rejects_weak_password_and_markup_in_name(): void
    {
        $this->post('/register', $this->payload(['password' => 'password', 'password_confirmation' => 'password']))
            ->assertSessionHasErrors('password');
        $this->post('/register', $this->payload(['name' => '<script>alert(1)</script>']))
            ->assertSessionHasErrors('name');
        $this->assertDatabaseCount('users', 0);
    }
}
