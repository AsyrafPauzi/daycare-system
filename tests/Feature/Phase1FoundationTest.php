<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase1FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_center_admin_can_view_their_organization(): void
    {
        $org = Organization::query()->create([
            'name' => 'School',
            'slug' => 'school',
        ]);

        $admin = User::query()->create([
            'organization_id' => $org->id,
            'name' => 'Admin',
            'email' => 'admin@school.test',
            'password' => bcrypt('password'),
            'role' => UserRole::CenterAdmin,
        ]);

        Sanctum::actingAs($admin);

        $response = $this->getJson("/v1/organizations/{$org->id}");

        $response->assertOk()
            ->assertJsonPath('name', 'School');
    }

    public function test_parent_can_fetch_my_children(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $parent = User::query()->where('email', 'parent@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($parent);

        $orgId = $parent->organization_id;

        $response = $this->getJson("/v1/organizations/{$orgId}/my-children");

        $response->assertOk()
            ->assertJsonStructure(['data' => [['id', 'first_name', 'enrollments']]]);

        $this->assertSame('Aina', $response->json('data.0.first_name'));
    }

    public function test_non_parent_cannot_fetch_my_children(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $teacher = User::query()->where('email', 'teacher@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($teacher);

        $orgId = $teacher->organization_id;

        $this->getJson("/v1/organizations/{$orgId}/my-children")->assertForbidden();
    }
}
