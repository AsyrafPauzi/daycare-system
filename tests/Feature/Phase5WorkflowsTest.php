<?php

namespace Tests\Feature;

use App\Enums\ConcernTicketStatus;
use App\Enums\IncidentStatus;
use App\Models\Child;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase5WorkflowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_creates_and_advances_incident(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $teacher = User::query()->where('email', 'teacher@demo-preschool.test')->firstOrFail();
        $child = Child::query()->where('first_name', 'Aina')->firstOrFail();
        Sanctum::actingAs($teacher);

        $orgId = $teacher->organization_id;

        $create = $this->postJson("/v1/organizations/{$orgId}/incidents", [
            'child_id' => $child->id,
            'title' => 'Test incident',
            'description' => 'Details here.',
        ])->assertCreated();

        $incidentId = $create->json('id');

        $this->postJson("/v1/organizations/{$orgId}/incidents/{$incidentId}/submit")->assertOk()
            ->assertJsonPath('status', IncidentStatus::Submitted->value);

        $this->postJson("/v1/organizations/{$orgId}/incidents/{$incidentId}/notify-parent")->assertOk()
            ->assertJsonPath('status', IncidentStatus::ParentNotified->value);

        $parent = User::query()->where('email', 'parent@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($parent);

        $this->postJson("/v1/organizations/{$orgId}/incidents/{$incidentId}/acknowledge")->assertOk()
            ->assertJsonPath('status', IncidentStatus::Acknowledged->value);

        Sanctum::actingAs($teacher);

        $this->postJson("/v1/organizations/{$orgId}/incidents/{$incidentId}/close")->assertOk()
            ->assertJsonPath('status', IncidentStatus::Closed->value);
    }

    public function test_parent_creates_concern_ticket_and_registrar_updates(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $parent = User::query()->where('email', 'parent@demo-preschool.test')->firstOrFail();
        $child = Child::query()->where('first_name', 'Aina')->firstOrFail();
        Sanctum::actingAs($parent);

        $orgId = $parent->organization_id;

        $tid = $this->postJson("/v1/organizations/{$orgId}/concern-tickets", [
            'child_id' => $child->id,
            'subject' => 'Concern',
            'body' => 'Body text',
        ])->assertCreated()->json('id');

        $registrar = User::query()->create([
            'organization_id' => $orgId,
            'name' => 'Registrar P5',
            'email' => 'registrar-p5@demo-preschool.test',
            'password' => bcrypt('password'),
            'role' => \App\Enums\UserRole::Registrar,
        ]);

        Sanctum::actingAs($registrar);

        $this->patchJson("/v1/organizations/{$orgId}/concern-tickets/{$tid}", [
            'status' => ConcernTicketStatus::InProgress->value,
        ])->assertOk()->assertJsonPath('status', ConcernTicketStatus::InProgress->value);
    }

    public function test_parent_starts_message_thread_and_teacher_replies(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $parent = User::query()->where('email', 'parent@demo-preschool.test')->firstOrFail();
        $teacher = User::query()->where('email', 'teacher@demo-preschool.test')->firstOrFail();
        $child = Child::query()->where('first_name', 'Aina')->firstOrFail();

        Sanctum::actingAs($parent);
        $orgId = $parent->organization_id;

        $threadId = $this->postJson("/v1/organizations/{$orgId}/message-threads", [
            'child_id' => $child->id,
            'subject' => 'Hello',
            'message' => 'First message',
        ])->assertCreated()->json('id');

        Sanctum::actingAs($teacher);

        $this->postJson("/v1/organizations/{$orgId}/message-threads/{$threadId}/messages", [
            'body' => 'Reply from teacher',
        ])->assertCreated()->assertJsonPath('body', 'Reply from teacher');
    }

    public function test_center_admin_publishes_announcement_with_room_target(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@demo-preschool.test')->firstOrFail();
        $orgId = $admin->organization_id;
        $branchId = \App\Models\Branch::query()->where('organization_id', $orgId)->firstOrFail()->id;
        $roomId = \App\Models\Room::query()->where('branch_id', $branchId)->firstOrFail()->id;

        Sanctum::actingAs($admin);

        $this->postJson("/v1/organizations/{$orgId}/announcements", [
            'title' => 'Room notice',
            'body' => 'Applies to this room.',
            'audience' => 'parents',
            'branch_id' => $branchId,
            'room_id' => $roomId,
        ])->assertCreated()->assertJsonPath('title', 'Room notice');
    }
}
