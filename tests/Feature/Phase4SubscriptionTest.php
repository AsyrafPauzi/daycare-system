<?php

namespace Tests\Feature;

use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Organization;
use App\Models\SaasPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase4SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_lists_saas_plans(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $super = User::query()->where('email', 'super@ecc-saas.test')->firstOrFail();
        Sanctum::actingAs($super);

        $this->getJson('/v1/saas-plans')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'starter');
    }

    public function test_center_admin_can_view_saas_subscription_with_usage(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($admin);

        $this->getJson("/v1/organizations/{$admin->organization_id}/saas-subscription")
            ->assertOk()
            ->assertJsonPath('subscription_status', 'active')
            ->assertJsonPath('usage.branch_count', 1)
            ->assertJsonStructure(['usage' => ['branch_count', 'active_children_count', 'staff_users_count'], 'plan_violations']);
    }

    public function test_parent_cannot_view_saas_subscription(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $parent = User::query()->where('email', 'parent@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($parent);

        $this->getJson("/v1/organizations/{$parent->organization_id}/saas-subscription")
            ->assertForbidden();
    }

    public function test_suspended_tenant_blocks_my_children_but_allows_org_read(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $org = Organization::query()->where('slug', 'demo-preschool')->firstOrFail();
        $org->update(['subscription_status' => SubscriptionStatus::Suspended]);

        $parent = User::query()->where('email', 'parent@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($parent);

        $this->getJson("/v1/organizations/{$org->id}/my-children")
            ->assertStatus(403)
            ->assertJsonPath('code', 'organization_suspended');

        $this->getJson("/v1/organizations/{$org->id}")
            ->assertOk()
            ->assertJsonPath('name', 'Demo Preschool');
    }

    public function test_center_admin_can_read_saas_subscription_when_suspended(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $org = Organization::query()->where('slug', 'demo-preschool')->firstOrFail();
        $org->update(['subscription_status' => SubscriptionStatus::Suspended]);

        $admin = User::query()->where('email', 'admin@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($admin);

        $this->getJson("/v1/organizations/{$org->id}/saas-subscription")
            ->assertOk()
            ->assertJsonPath('subscription_status', 'suspended');
    }

    public function test_super_admin_can_reactivate_suspended_org(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $org = Organization::query()->where('slug', 'demo-preschool')->firstOrFail();
        $org->update(['subscription_status' => SubscriptionStatus::Suspended]);

        $super = User::query()->where('email', 'super@ecc-saas.test')->firstOrFail();
        Sanctum::actingAs($super);

        $this->patchJson("/v1/organizations/{$org->id}/saas-subscription", [
            'subscription_status' => 'active',
        ])
            ->assertOk()
            ->assertJsonPath('subscription_status', 'active');

        $parent = User::query()->where('email', 'parent@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($parent);

        $this->getJson("/v1/organizations/{$org->id}/my-children")->assertOk();
    }

    public function test_saas_webhook_stub_sets_past_due_and_optional_suspend(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $org = Organization::query()->where('slug', 'demo-preschool')->firstOrFail();

        $this->postJson('/v1/webhooks/saas/stripe', [
            'organization_id' => $org->id,
            'event_type' => 'invoice.payment_failed',
            'suspend' => true,
        ])
            ->assertOk()
            ->assertJsonPath('received', true);

        $org->refresh();
        $this->assertSame(SubscriptionStatus::Suspended, $org->subscription_status);
    }

    public function test_cannot_add_branch_beyond_plan_limit(): void
    {
        $plan = SaasPlan::query()->create([
            'name' => 'Single site',
            'slug' => 'single-site-test',
            'description' => null,
            'price_cents' => 99_00,
            'currency' => 'MYR',
            'max_branches' => 1,
            'max_active_children' => 10,
            'max_staff_users' => 5,
            'is_active' => true,
        ]);

        $org = Organization::query()->create([
            'name' => 'Limit School',
            'slug' => 'limit-school',
            'subscription_status' => SubscriptionStatus::Active,
            'saas_plan_id' => $plan->id,
        ]);

        Branch::query()->create([
            'organization_id' => $org->id,
            'name' => 'First',
            'code' => 'A',
            'is_active' => true,
        ]);

        $admin = User::query()->create([
            'organization_id' => $org->id,
            'name' => 'Admin',
            'email' => 'admin@limit-school.test',
            'password' => bcrypt('password'),
            'role' => UserRole::CenterAdmin,
        ]);

        Sanctum::actingAs($admin);

        $this->postJson("/v1/organizations/{$org->id}/branches", [
            'name' => 'Second',
            'code' => 'B',
        ])
            ->assertStatus(422);
    }
}
