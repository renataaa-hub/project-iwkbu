<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_user_without_permission_cannot_view_documents(): void
    {
        // Petugas tidak punya permission documents.view
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('petugas');

        $this->actingAs($user)
            ->get(route('master.documents.index'))
            ->assertForbidden();
    }

    public function test_user_with_permission_can_view_documents(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('admin');

        $this->actingAs($user)
            ->get(route('master.documents.index'))
            ->assertOk();
    }
}
