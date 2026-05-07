<?php

namespace Database\Seeders;

use App\Enums\ConcernTicketStatus;
use App\Enums\GalleryAlbumStatus;
use App\Enums\IncidentStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PublicationStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\Child;
use App\Models\Enrollment;
use App\Models\Family;
use App\Models\FeePlan;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Appraisal;
use App\Models\ConcernTicket;
use App\Models\ConsentRecord;
use App\Models\ConsentType;
use App\Models\CurriculumPost;
use App\Models\DiaryEntry;
use App\Models\GalleryAlbum;
use App\Models\GalleryItem;
use App\Models\Incident;
use App\Models\InvoiceLine;
use App\Models\Organization;
use App\Models\Room;
use App\Models\SaasPlan;
use App\Models\User;
use App\Services\GalleryAlbumWorkflowService;
use App\Services\InvoiceBillingService;
use App\Services\MessageThreadService;
use App\Services\PublicationWorkflowService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = bcrypt('password');

        User::query()->create([
            'organization_id' => null,
            'name' => 'Platform Super Admin',
            'email' => 'super@ecc-saas.test',
            'password' => $password,
            'role' => UserRole::SuperAdmin,
        ]);

        $planStarter = SaasPlan::query()->create([
            'name' => 'Starter',
            'slug' => 'starter',
            'description' => 'Up to a few branches and moderate enrollment (demo).',
            'price_cents' => 199_00,
            'currency' => 'MYR',
            'max_branches' => 3,
            'max_active_children' => 60,
            'max_staff_users' => 15,
            'is_active' => true,
        ]);

        SaasPlan::query()->create([
            'name' => 'Growth',
            'slug' => 'growth',
            'description' => 'Larger campuses — higher limits.',
            'price_cents' => 499_00,
            'currency' => 'MYR',
            'max_branches' => null,
            'max_active_children' => null,
            'max_staff_users' => null,
            'is_active' => true,
        ]);

        $org = Organization::query()->create([
            'name' => 'Demo Preschool',
            'slug' => 'demo-preschool',
            'billing_email' => 'billing@demo-preschool.test',
            'subscription_status' => SubscriptionStatus::Active,
            'saas_plan_id' => $planStarter->id,
            'saas_current_period_end' => now()->addMonth(),
        ]);

        $centerAdmin = User::query()->create([
            'organization_id' => $org->id,
            'name' => 'Center Admin',
            'email' => 'admin@demo-preschool.test',
            'password' => $password,
            'role' => UserRole::CenterAdmin,
        ]);

        $branch = Branch::query()->create([
            'organization_id' => $org->id,
            'name' => 'Main Campus',
            'code' => 'MAIN',
            'address' => 'Kuala Lumpur',
            'is_active' => true,
        ]);

        $room = Room::query()->create([
            'branch_id' => $branch->id,
            'name' => 'Toddler A',
            'age_group' => '2-3',
        ]);

        $teacher = User::query()->create([
            'organization_id' => $org->id,
            'name' => 'Demo Teacher',
            'email' => 'teacher@demo-preschool.test',
            'password' => $password,
            'role' => UserRole::Teacher,
        ]);
        $teacher->rooms()->attach($room->id);

        $family = Family::query()->create([
            'organization_id' => $org->id,
            'name' => 'Demo Family',
        ]);

        $parentUser = User::query()->create([
            'organization_id' => $org->id,
            'name' => 'Demo Parent',
            'email' => 'parent@demo-preschool.test',
            'password' => $password,
            'role' => UserRole::Parent,
        ]);

        $guardian = Guardian::query()->create([
            'organization_id' => $org->id,
            'user_id' => $parentUser->id,
            'name' => 'Demo Parent',
            'email' => 'parent@demo-preschool.test',
        ]);
        $family->guardians()->attach($guardian->id, ['relationship' => 'parent']);

        $child = Child::query()->create([
            'organization_id' => $org->id,
            'family_id' => $family->id,
            'first_name' => 'Aina',
            'last_name' => 'Demo',
            'date_of_birth' => now()->subYears(3),
        ]);
        $child->guardians()->attach($guardian->id, ['can_pickup' => true]);

        Enrollment::query()->create([
            'child_id' => $child->id,
            'branch_id' => $branch->id,
            'room_id' => $room->id,
            'status' => 'active',
            'enrolled_at' => now()->toDateString(),
        ]);

        Announcement::query()->create([
            'organization_id' => $org->id,
            'branch_id' => null,
            'author_id' => $centerAdmin->id,
            'title' => 'Welcome to Demo Preschool',
            'body' => 'This is a seeded announcement. Parents and staff will see school updates here.',
            'audience' => 'parents',
            'published_at' => now(),
            'is_pinned' => true,
        ]);

        $billing = app(InvoiceBillingService::class);

        $feePlan = FeePlan::query()->create([
            'organization_id' => $org->id,
            'name' => 'Monthly tuition',
            'description' => 'Standard monthly fee (demo)',
            'amount_cents' => 120_000,
            'currency' => 'MYR',
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $invoice = Invoice::query()->create([
            'organization_id' => $org->id,
            'family_id' => $family->id,
            'fee_plan_id' => $feePlan->id,
            'invoice_number' => $billing->generateInvoiceNumber($org),
            'status' => InvoiceStatus::Draft,
            'total_cents' => 0,
            'balance_cents' => 0,
            'currency' => 'MYR',
            'due_at' => now()->addDays(14),
            'notes' => 'Seeded invoice for Phase 3 billing demo',
        ]);

        InvoiceLine::query()->create([
            'invoice_id' => $invoice->id,
            'child_id' => $child->id,
            'description' => 'Monthly tuition — '.now()->format('F Y'),
            'quantity' => 1,
            'unit_amount_cents' => 120_000,
            'line_total_cents' => 120_000,
        ]);

        $billing->recalculateDraftTotals($invoice->fresh());
        $billing->issue($invoice->fresh());

        $billing->recordPayment(
            $invoice->fresh(),
            60_000,
            $centerAdmin,
            'seed-demo-payment-1',
            'manual',
            ['note' => 'Seeded partial payment (e.g. bank transfer)']
        );

        Incident::query()->create([
            'organization_id' => $org->id,
            'branch_id' => $branch->id,
            'room_id' => $room->id,
            'child_id' => $child->id,
            'created_by_user_id' => $teacher->id,
            'status' => IncidentStatus::Draft,
            'title' => 'Minor bump (demo incident)',
            'description' => 'Seeded draft incident — staff can submit → notify parent → close.',
        ]);

        ConcernTicket::query()->create([
            'organization_id' => $org->id,
            'child_id' => $child->id,
            'created_by_user_id' => $parentUser->id,
            'status' => ConcernTicketStatus::Open,
            'subject' => 'Question about schedule (demo ticket)',
            'body' => 'Seeded parent concern ticket for Phase 5.',
        ]);

        app(MessageThreadService::class)->createThread(
            $org,
            $child,
            $parentUser,
            'Aina — pickup note (demo thread)',
            'Seeded message thread. Room teachers and guardians are participants.'
        );

        $mediaConsent = ConsentType::query()->create([
            'organization_id' => $org->id,
            'key' => 'media_publish',
            'label' => 'Photo & video (class gallery)',
            'version' => 1,
        ]);

        ConsentRecord::query()->create([
            'consent_type_id' => $mediaConsent->id,
            'child_id' => $child->id,
            'guardian_id' => $guardian->id,
            'granted_at' => now(),
            'withdrawn_at' => null,
        ]);

        $publication = app(PublicationWorkflowService::class);

        $diary = DiaryEntry::query()->create([
            'organization_id' => $org->id,
            'child_id' => $child->id,
            'author_id' => $teacher->id,
            'entry_date' => now()->toDateString(),
            'title' => 'Fun Friday',
            'body' => 'We explored water play and songs.',
            'status' => PublicationStatus::Draft,
        ]);
        $publication->publishDiary($diary->fresh());

        $curriculum = CurriculumPost::query()->create([
            'organization_id' => $org->id,
            'room_id' => $room->id,
            'author_id' => $teacher->id,
            'week_start_date' => now()->startOfWeek()->toDateString(),
            'title' => 'This week',
            'body' => 'Colors and shapes; outdoor time daily.',
            'status' => PublicationStatus::Draft,
        ]);
        $publication->publishCurriculum($curriculum->fresh());

        $appraisal = Appraisal::query()->create([
            'organization_id' => $org->id,
            'child_id' => $child->id,
            'author_id' => $teacher->id,
            'period_label' => 'Q1 '.now()->year,
            'body' => 'Aina is settling in well and showing curiosity.',
            'status' => PublicationStatus::Draft,
        ]);
        $publication->publishAppraisal($appraisal->fresh());

        $album = GalleryAlbum::query()->create([
            'organization_id' => $org->id,
            'room_id' => $room->id,
            'created_by_user_id' => $teacher->id,
            'title' => 'Outdoor play',
            'album_date' => now()->toDateString(),
            'status' => GalleryAlbumStatus::Draft,
        ]);
        $path = 'gallery/'.$org->id.'/'.$album->id.'/demo.txt';
        Storage::disk('public')->put($path, 'Demo gallery placeholder file.');
        GalleryItem::query()->create([
            'gallery_album_id' => $album->id,
            'caption' => 'Seeded item',
            'storage_path' => $path,
            'mime_type' => 'text/plain',
            'sort_order' => 0,
        ]);
        app(GalleryAlbumWorkflowService::class)->release($album->fresh());
    }
}
