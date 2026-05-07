<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Family;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\User;
use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase3BillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_stripe_webhook_stub_does_not_require_auth(): void
    {
        $this->postJson('/v1/webhooks/payments/stripe', [])
            ->assertOk()
            ->assertJsonPath('received', true);
    }

    public function test_parent_lists_my_invoices_with_seeded_data(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $parent = User::query()->where('email', 'parent@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($parent);

        $orgId = $parent->organization_id;

        $this->getJson("/v1/organizations/{$orgId}/my-invoices")
            ->assertOk()
            ->assertJsonPath('data.0.balance_cents', 60_000)
            ->assertJsonPath('data.0.status', 'partially_paid');
    }

    public function test_parent_can_view_invoice_detail(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $parent = User::query()->where('email', 'parent@demo-preschool.test')->firstOrFail();
        $invoice = Invoice::query()->where('organization_id', $parent->organization_id)->firstOrFail();

        Sanctum::actingAs($parent);

        $this->getJson("/v1/organizations/{$parent->organization_id}/invoices/{$invoice->id}")
            ->assertOk()
            ->assertJsonPath('invoice_number', $invoice->invoice_number)
            ->assertJsonPath('lines.0.quantity', 1);
    }

    public function test_parent_cannot_list_staff_invoice_index(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $parent = User::query()->where('email', 'parent@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($parent);

        $this->getJson("/v1/organizations/{$parent->organization_id}/invoices")
            ->assertForbidden();
    }

    public function test_teacher_cannot_list_invoices(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $teacher = User::query()->where('email', 'teacher@demo-preschool.test')->firstOrFail();
        Sanctum::actingAs($teacher);

        $this->getJson("/v1/organizations/{$teacher->organization_id}/invoices")
            ->assertForbidden();
    }

    public function test_center_admin_records_payment_idempotent(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@demo-preschool.test')->firstOrFail();
        $invoice = Invoice::query()->where('organization_id', $admin->organization_id)->firstOrFail();

        Sanctum::actingAs($admin);
        $orgId = $admin->organization_id;

        $payload = [
            'amount_cents' => 60_000,
            'idempotency_key' => 'test-pay-duplicate',
        ];

        $first = $this->postJson("/v1/organizations/{$orgId}/invoices/{$invoice->id}/payments", $payload)->assertCreated();
        $second = $this->postJson("/v1/organizations/{$orgId}/invoices/{$invoice->id}/payments", $payload)->assertCreated();

        $this->assertSame($first->json('id'), $second->json('id'));

        $invoice->refresh();
        $this->assertSame(0, $invoice->balance_cents);
        $this->assertSame('paid', $invoice->status->value);
    }

    public function test_void_rejected_when_payments_exist(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@demo-preschool.test')->firstOrFail();
        $orgId = $admin->organization_id;
        $familyId = Family::query()->where('organization_id', $orgId)->firstOrFail()->id;
        $child = Child::query()->where('family_id', $familyId)->firstOrFail();

        Sanctum::actingAs($admin);

        $invId = $this->postJson("/v1/organizations/{$orgId}/invoices", [
            'family_id' => $familyId,
        ])->assertCreated()->json('id');

        $this->postJson("/v1/organizations/{$orgId}/invoices/{$invId}/lines", [
            'description' => 'Fee',
            'unit_amount_cents' => 5_000,
            'quantity' => 1,
            'child_id' => $child->id,
        ])->assertCreated();

        $this->postJson("/v1/organizations/{$orgId}/invoices/{$invId}/issue")->assertOk();

        $this->postJson("/v1/organizations/{$orgId}/invoices/{$invId}/payments", [
            'amount_cents' => 1_000,
        ])->assertCreated();

        $this->postJson("/v1/organizations/{$orgId}/invoices/{$invId}/void", [
            'reason' => 'Should not work',
        ])->assertStatus(422);
    }

    public function test_registrar_can_list_invoices_read_only(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $org = Organization::query()->where('slug', 'demo-preschool')->firstOrFail();
        $registrar = User::query()->create([
            'organization_id' => $org->id,
            'name' => 'Registrar',
            'email' => 'registrar-billing-test@demo-preschool.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Registrar,
        ]);

        Sanctum::actingAs($registrar);

        $list = $this->getJson("/v1/organizations/{$org->id}/invoices")
            ->assertOk()
            ->json('data');
        $this->assertNotEmpty($list);
        $this->assertGreaterThan(0, $list[0]['id']);

        $this->postJson("/v1/organizations/{$org->id}/invoices", [
            'family_id' => Family::query()->where('organization_id', $org->id)->firstOrFail()->id,
        ])->assertForbidden();
    }
}
