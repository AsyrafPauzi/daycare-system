<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Child;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase2AttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_can_check_in_and_check_out(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $parent = User::query()->where('email', 'parent@demo-preschool.test')->firstOrFail();
        $child = Child::query()->where('first_name', 'Aina')->firstOrFail();
        Sanctum::actingAs($parent);

        $orgId = $parent->organization_id;

        $this->postJson("/v1/organizations/{$orgId}/children/{$child->id}/attendance-events", [
            'event_type' => 'check_in',
        ])->assertCreated()
            ->assertJsonPath('event_type', 'check_in')
            ->assertJsonPath('actor_role', 'parent');

        $this->postJson("/v1/organizations/{$orgId}/children/{$child->id}/attendance-events", [
            'event_type' => 'check_out',
        ])->assertCreated()
            ->assertJsonPath('event_type', 'check_out');
    }

    public function test_teacher_can_assisted_check_in_with_reason(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $parent = User::query()->where('email', 'parent@demo-preschool.test')->firstOrFail();
        $teacher = User::query()->where('email', 'teacher@demo-preschool.test')->firstOrFail();
        $child = Child::query()->where('first_name', 'Aina')->firstOrFail();
        $orgId = (int) $parent->organization_id;

        Sanctum::actingAs($parent);
        $this->postJson("/v1/organizations/{$orgId}/children/{$child->id}/attendance-events", [
            'event_type' => 'check_in',
        ])->assertCreated();

        $this->postJson("/v1/organizations/{$orgId}/children/{$child->id}/attendance-events", [
            'event_type' => 'check_out',
        ])->assertCreated();

        Sanctum::actingAs($teacher);
        $this->postJson("/v1/organizations/{$orgId}/children/{$child->id}/attendance-events", [
            'event_type' => 'check_in',
            'assisted_reason' => 'Parent forgot phone; confirmed verbally.',
        ])->assertCreated()
            ->assertJsonPath('assisted_reason', 'Parent forgot phone; confirmed verbally.')
            ->assertJsonPath('actor_role', 'teacher');
    }

    public function test_teacher_cannot_record_without_assisted_reason(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $teacher = User::query()->where('email', 'teacher@demo-preschool.test')->firstOrFail();
        $child = Child::query()->where('first_name', 'Aina')->firstOrFail();
        Sanctum::actingAs($teacher);

        $orgId = $teacher->organization_id;

        $this->postJson("/v1/organizations/{$orgId}/children/{$child->id}/attendance-events", [
            'event_type' => 'check_in',
        ])->assertStatus(422);
    }

    public function test_finance_cannot_record_attendance(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $org = Organization::query()->where('slug', 'demo-preschool')->firstOrFail();
        $finance = User::query()->create([
            'organization_id' => $org->id,
            'name' => 'Finance',
            'email' => 'finance@demo-preschool.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Finance,
        ]);
        $child = Child::query()->firstOrFail();
        Sanctum::actingAs($finance);

        $this->postJson("/v1/organizations/{$org->id}/children/{$child->id}/attendance-events", [
            'event_type' => 'check_in',
            'assisted_reason' => 'x',
        ])->assertForbidden();
    }

    public function test_room_roster_lists_enrolled_children_for_teacher(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $teacher = User::query()->where('email', 'teacher@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($teacher);

        $orgId = $teacher->organization_id;
        $branchId = \App\Models\Branch::query()->where('organization_id', $orgId)->firstOrFail()->id;
        $roomId = \App\Models\Room::query()->where('branch_id', $branchId)->firstOrFail()->id;

        $response = $this->getJson("/v1/organizations/{$orgId}/branches/{$branchId}/rooms/{$roomId}/enrolled-children");

        $response->assertOk()
            ->assertJsonPath('data.0.first_name', 'Aina');
    }
}
