<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_ok(): void
    {
        $response = $this->getJson('/v1/health');

        $response->assertOk()
            ->assertJsonPath('status', 'ok');
    }

    public function test_login_returns_token_for_valid_user(): void
    {
        $org = Organization::query()->create([
            'name' => 'Test Org',
            'slug' => 'test-org',
        ]);

        User::query()->create([
            'organization_id' => $org->id,
            'name' => 'Admin',
            'email' => 'admin@test.org',
            'password' => bcrypt('secret'),
            'role' => UserRole::CenterAdmin,
        ]);

        $response = $this->postJson('/v1/auth/login', [
            'email' => 'admin@test.org',
            'password' => 'secret',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'email', 'role']]);
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/v1/auth/me')->assertUnauthorized();
    }
}
