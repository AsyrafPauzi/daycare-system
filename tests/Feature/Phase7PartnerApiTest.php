<?php

namespace Tests\Feature;

use App\Enums\SubscriptionStatus;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase7PartnerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_center_admin_creates_partner_token_and_lists_children(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($admin);

        $orgId = $admin->organization_id;

        $created = $this->postJson("/v1/organizations/{$orgId}/partner-tokens", [
            'name' => 'BI export',
            'abilities' => ['children_read', 'attendance_export'],
        ])->assertCreated();

        $plain = $created->json('token');
        $this->assertStringStartsWith('dcc_pat_', $plain);

        $this->getJson("/v1/partner/organizations/{$orgId}/children", [
            'Authorization' => 'Bearer '.$plain,
        ])->assertOk()
            ->assertJsonPath('data.0.first_name', 'Aina');
    }

    public function test_partner_token_wrong_scope_returns_403(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($admin);
        $orgId = $admin->organization_id;

        $plain = $this->postJson("/v1/organizations/{$orgId}/partner-tokens", [
            'name' => 'Children only',
            'abilities' => ['children_read'],
        ])->assertCreated()->json('token');

        $this->getJson("/v1/partner/organizations/{$orgId}/exports/attendance", [
            'Authorization' => 'Bearer '.$plain,
        ])->assertForbidden()
            ->assertJsonPath('code', 'insufficient_partner_scope');
    }

    public function test_partner_token_wrong_organization_returns_403(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($admin);
        $orgId = $admin->organization_id;

        $plain = $this->postJson("/v1/organizations/{$orgId}/partner-tokens", [
            'name' => 'Test',
            'abilities' => ['children_read'],
        ])->assertCreated()->json('token');

        $otherOrg = Organization::query()->create([
            'name' => 'Other School',
            'slug' => 'other-school',
            'billing_email' => 'b@other.test',
            'subscription_status' => SubscriptionStatus::Active,
        ]);

        $this->getJson("/v1/partner/organizations/{$otherOrg->id}/children", [
            'Authorization' => 'Bearer '.$plain,
        ])->assertForbidden()
            ->assertJsonPath('code', 'partner_token_organization_mismatch');
    }

    public function test_revoked_partner_token_returns_401(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($admin);
        $orgId = $admin->organization_id;

        $res = $this->postJson("/v1/organizations/{$orgId}/partner-tokens", [
            'name' => 'Revoke me',
            'abilities' => ['children_read'],
        ])->assertCreated();

        $plain = $res->json('token');
        $id = $res->json('id');

        $this->deleteJson("/v1/organizations/{$orgId}/partner-tokens/{$id}")->assertNoContent();

        $this->getJson("/v1/partner/organizations/{$orgId}/children", [
            'Authorization' => 'Bearer '.$plain,
        ])->assertUnauthorized()
            ->assertJsonPath('code', 'invalid_partner_token');
    }

    public function test_suspended_organization_blocks_partner_api(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($admin);
        $orgId = $admin->organization_id;

        $plain = $this->postJson("/v1/organizations/{$orgId}/partner-tokens", [
            'name' => 'Suspended test',
            'abilities' => ['children_read'],
        ])->assertCreated()->json('token');

        Organization::query()->whereKey($orgId)->update(['subscription_status' => SubscriptionStatus::Suspended]);

        $this->getJson("/v1/partner/organizations/{$orgId}/children", [
            'Authorization' => 'Bearer '.$plain,
        ])->assertForbidden()
            ->assertJsonPath('code', 'organization_suspended');
    }

    public function test_parent_cannot_manage_partner_tokens(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $parent = User::query()->where('email', 'parent@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($parent);
        $orgId = $parent->organization_id;

        $this->postJson("/v1/organizations/{$orgId}/partner-tokens", [
            'name' => 'X',
            'abilities' => ['children_read'],
        ])->assertForbidden();
    }

    public function test_attendance_export_csv_stream(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($admin);
        $orgId = $admin->organization_id;

        $plain = $this->postJson("/v1/organizations/{$orgId}/partner-tokens", [
            'name' => 'Export',
            'abilities' => ['attendance_export'],
        ])->assertCreated()->json('token');

        $this->get("/v1/partner/organizations/{$orgId}/exports/attendance", [
            'Authorization' => 'Bearer '.$plain,
        ])->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
