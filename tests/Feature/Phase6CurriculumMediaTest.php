<?php

namespace Tests\Feature;

use App\Enums\GalleryAlbumStatus;
use App\Enums\PublicationStatus;
use App\Models\Child;
use App\Models\ConsentRecord;
use App\Models\ConsentType;
use App\Models\GalleryAlbum;
use App\Models\GalleryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase6CurriculumMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_sees_published_diary_and_appraisal_pdf(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $parent = User::query()->where('email', 'parent@demo-preschool.test')->firstOrFail();
        $child = Child::query()->where('first_name', 'Aina')->firstOrFail();
        $orgId = $parent->organization_id;

        Sanctum::actingAs($parent);

        $diary = $this->getJson("/v1/organizations/{$orgId}/children/{$child->id}/diary-entries")
            ->assertOk()
            ->json('data');

        $this->assertNotEmpty($diary);
        $this->assertSame(PublicationStatus::Published->value, $diary[0]['status']);

        $appraisals = $this->getJson("/v1/organizations/{$orgId}/children/{$child->id}/appraisals")
            ->assertOk()
            ->json('data');

        $this->assertNotEmpty($appraisals);
        $appraisalId = $appraisals[0]['id'];

        $this->get("/v1/organizations/{$orgId}/children/{$child->id}/appraisals/{$appraisalId}/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_parent_gallery_file_requires_consent_and_released_album(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $parent = User::query()->where('email', 'parent@demo-preschool.test')->firstOrFail();
        $child = Child::query()->where('first_name', 'Aina')->firstOrFail();
        $orgId = $parent->organization_id;

        $album = GalleryAlbum::query()->where('title', 'Outdoor play')->firstOrFail();
        $item = GalleryItem::query()->where('gallery_album_id', $album->id)->firstOrFail();
        $consentType = ConsentType::query()->where('key', 'media_publish')->firstOrFail();
        $record = ConsentRecord::query()
            ->where('consent_type_id', $consentType->id)
            ->where('child_id', $child->id)
            ->firstOrFail();

        Sanctum::actingAs($parent);

        $this->getJson("/v1/organizations/{$orgId}/gallery-items/{$item->id}/file")
            ->assertOk();

        $record->update(['withdrawn_at' => now(), 'granted_at' => null]);

        $this->getJson("/v1/organizations/{$orgId}/gallery-items/{$item->id}/file")
            ->assertForbidden();

        $record->update(['granted_at' => now(), 'withdrawn_at' => null]);
        $album->update(['status' => GalleryAlbumStatus::Draft]);

        $this->getJson("/v1/organizations/{$orgId}/gallery-items/{$item->id}/file")
            ->assertForbidden();
    }

    public function test_teacher_publishes_curriculum_post(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $teacher = User::query()->where('email', 'teacher@demo-preschool.test')->firstOrFail();
        $orgId = $teacher->organization_id;
        $roomId = \App\Models\Room::query()->whereHas('branch', fn ($q) => $q->where('organization_id', $orgId))->firstOrFail()->id;

        Sanctum::actingAs($teacher);

        $create = $this->postJson("/v1/organizations/{$orgId}/rooms/{$roomId}/curriculum-posts", [
            'week_start_date' => now()->startOfWeek()->toDateString(),
            'title' => 'New week',
            'body' => 'Planned activities.',
        ])->assertCreated();

        $postId = $create->json('id');

        $this->postJson("/v1/organizations/{$orgId}/rooms/{$roomId}/curriculum-posts/{$postId}/publish")
            ->assertOk()
            ->assertJsonPath('status', PublicationStatus::Published->value);
    }
}
