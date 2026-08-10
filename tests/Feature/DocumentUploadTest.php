<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class DocumentUploadTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_user_without_permission_cannot_view_documents()
    {
        $user = User::factory()->create();
        
        $response = $this->actingAs($user)->get(route('master.documents.index'));
        $response->assertStatus(403);
    }

    public function test_user_with_permission_can_view_documents()
    {
        $user = clone User::factory()->create();
        // Give permission in a real scenario, here we mock or assume setup.
        // If RolePermissionSeeder is used, assign role. For now we assume we mock the gate.
        
        // As a quick workaround for testing without DB setup overhead:
        $user = User::factory()->create();
        $user->assignRole('super-admin'); // assuming super-admin exists and has all perms
        
        $response = $this->actingAs($user)->get(route('master.documents.index'));
        // Might redirect or succeed depending on route config.
        $response->assertStatus(200);
    }
}
