<?php

use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\AttendanceEventController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AppraisalController;
use App\Http\Controllers\Api\V1\BranchController;
use App\Http\Controllers\Api\V1\ChildConsentRecordController;
use App\Http\Controllers\Api\V1\ConcernTicketController;
use App\Http\Controllers\Api\V1\ConsentTypeController;
use App\Http\Controllers\Api\V1\CurriculumPostController;
use App\Http\Controllers\Api\V1\DiaryEntryController;
use App\Http\Controllers\Api\V1\FeePlanController;
use App\Http\Controllers\Api\V1\GalleryAlbumController;
use App\Http\Controllers\Api\V1\GalleryItemFileController;
use App\Http\Controllers\Api\V1\IncidentController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\MessageThreadController;
use App\Http\Controllers\Api\V1\MyChildrenController;
use App\Http\Controllers\Api\V1\MyInvoicesController;
use App\Http\Controllers\Api\V1\OrganizationController;
use App\Http\Controllers\Api\V1\OrganizationPartnerTokenController;
use App\Http\Controllers\Api\V1\OrganizationSaasSubscriptionController;
use App\Http\Controllers\Api\V1\Partner\PartnerAttendanceExportController;
use App\Http\Controllers\Api\V1\Partner\PartnerChildController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PaymentWebhookController;
use App\Http\Controllers\Api\V1\RoomController;
use App\Http\Controllers\Api\V1\SaasPlanController;
use App\Http\Controllers\Api\V1\SaasWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'daycare-ecc-saas',
    ]);
});

Route::post('/webhooks/payments/stripe', [PaymentWebhookController::class, 'stripe']);
Route::post('/webhooks/saas/stripe', [SaasWebhookController::class, 'stripe']);

Route::prefix('partner')->group(function () {
    Route::middleware(['partner.token', 'partner.subscription'])->group(function () {
        Route::get('/organizations/{organization}/children', [PartnerChildController::class, 'index'])
            ->middleware('partner.ability:children_read');
        Route::get('/organizations/{organization}/exports/attendance', [PartnerAttendanceExportController::class, 'attendance'])
            ->middleware('partner.ability:attendance_export');
    });
});

Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register-school', [AuthController::class, 'registerSchool']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::get('/organizations', [OrganizationController::class, 'index']);
    Route::post('/organizations', [OrganizationController::class, 'store']);

    Route::get('/saas-plans', [SaasPlanController::class, 'index']);

    Route::get('/organizations/{organization}', [OrganizationController::class, 'show'])
        ->name('organizations.show');
    Route::get('/organizations/{organization}/saas-subscription', [OrganizationSaasSubscriptionController::class, 'show'])
        ->name('organizations.saas-subscription.show');
    Route::patch('/organizations/{organization}/saas-subscription', [OrganizationSaasSubscriptionController::class, 'update']);

    Route::middleware('subscription.organization')->group(function () {
        Route::get('/organizations/{organization}/branches', [BranchController::class, 'index']);
        Route::post('/organizations/{organization}/branches', [BranchController::class, 'store']);
        Route::get('/organizations/{organization}/branches/{branch}', [BranchController::class, 'show']);

        Route::get('/organizations/{organization}/branches/{branch}/rooms', [RoomController::class, 'index']);
        Route::post('/organizations/{organization}/branches/{branch}/rooms', [RoomController::class, 'store']);
        Route::get('/organizations/{organization}/branches/{branch}/rooms/{room}/enrolled-children', [RoomController::class, 'enrolledChildren']);

        Route::get('/organizations/{organization}/children/{child}/attendance-events', [AttendanceEventController::class, 'index']);
        Route::post('/organizations/{organization}/children/{child}/attendance-events', [AttendanceEventController::class, 'store']);

        Route::get('/organizations/{organization}/announcements', [AnnouncementController::class, 'index']);
        Route::post('/organizations/{organization}/announcements', [AnnouncementController::class, 'store']);
        Route::patch('/organizations/{organization}/announcements/{announcement}', [AnnouncementController::class, 'update']);
        Route::delete('/organizations/{organization}/announcements/{announcement}', [AnnouncementController::class, 'destroy']);

        Route::get('/organizations/{organization}/incidents', [IncidentController::class, 'index']);
        Route::post('/organizations/{organization}/incidents', [IncidentController::class, 'store']);
        Route::get('/organizations/{organization}/incidents/{incident}', [IncidentController::class, 'show']);
        Route::post('/organizations/{organization}/incidents/{incident}/submit', [IncidentController::class, 'submit']);
        Route::post('/organizations/{organization}/incidents/{incident}/notify-parent', [IncidentController::class, 'notifyParent']);
        Route::post('/organizations/{organization}/incidents/{incident}/acknowledge', [IncidentController::class, 'acknowledge']);
        Route::post('/organizations/{organization}/incidents/{incident}/close', [IncidentController::class, 'close']);

        Route::get('/organizations/{organization}/concern-tickets', [ConcernTicketController::class, 'index']);
        Route::post('/organizations/{organization}/concern-tickets', [ConcernTicketController::class, 'store']);
        Route::get('/organizations/{organization}/concern-tickets/{ticket}', [ConcernTicketController::class, 'show']);
        Route::patch('/organizations/{organization}/concern-tickets/{ticket}', [ConcernTicketController::class, 'update']);

        Route::get('/organizations/{organization}/message-threads', [MessageThreadController::class, 'index']);
        Route::post('/organizations/{organization}/message-threads', [MessageThreadController::class, 'store']);
        Route::get('/organizations/{organization}/message-threads/{thread}', [MessageThreadController::class, 'show']);
        Route::post('/organizations/{organization}/message-threads/{thread}/messages', [MessageThreadController::class, 'storeMessage']);

        Route::get('/organizations/{organization}/my-children', [MyChildrenController::class, 'index']);

        Route::get('/organizations/{organization}/fee-plans', [FeePlanController::class, 'index']);
        Route::post('/organizations/{organization}/fee-plans', [FeePlanController::class, 'store']);
        Route::patch('/organizations/{organization}/fee-plans/{feePlan}', [FeePlanController::class, 'update']);

        Route::get('/organizations/{organization}/invoices', [InvoiceController::class, 'index']);
        Route::post('/organizations/{organization}/invoices', [InvoiceController::class, 'store']);
        Route::get('/organizations/{organization}/invoices/{invoice}', [InvoiceController::class, 'show']);
        Route::post('/organizations/{organization}/invoices/{invoice}/lines', [InvoiceController::class, 'storeLine']);
        Route::post('/organizations/{organization}/invoices/{invoice}/issue', [InvoiceController::class, 'issue']);
        Route::post('/organizations/{organization}/invoices/{invoice}/void', [InvoiceController::class, 'void']);
        Route::post('/organizations/{organization}/invoices/{invoice}/payments', [PaymentController::class, 'store']);

        Route::get('/organizations/{organization}/my-invoices', [MyInvoicesController::class, 'index']);

        Route::get('/organizations/{organization}/partner-tokens', [OrganizationPartnerTokenController::class, 'index']);
        Route::post('/organizations/{organization}/partner-tokens', [OrganizationPartnerTokenController::class, 'store']);
        Route::delete('/organizations/{organization}/partner-tokens/{partnerToken}', [OrganizationPartnerTokenController::class, 'destroy']);

        Route::get('/organizations/{organization}/consent-types', [ConsentTypeController::class, 'index']);
        Route::get('/organizations/{organization}/children/{child}/consent-records', [ChildConsentRecordController::class, 'index']);
        Route::post('/organizations/{organization}/children/{child}/consent-records', [ChildConsentRecordController::class, 'upsert']);

        Route::get('/organizations/{organization}/children/{child}/diary-entries', [DiaryEntryController::class, 'index']);
        Route::post('/organizations/{organization}/children/{child}/diary-entries', [DiaryEntryController::class, 'store']);
        Route::patch('/organizations/{organization}/children/{child}/diary-entries/{diaryEntry}', [DiaryEntryController::class, 'update']);
        Route::post('/organizations/{organization}/children/{child}/diary-entries/{diaryEntry}/publish', [DiaryEntryController::class, 'publish']);

        Route::get('/organizations/{organization}/rooms/{room}/curriculum-posts', [CurriculumPostController::class, 'index']);
        Route::post('/organizations/{organization}/rooms/{room}/curriculum-posts', [CurriculumPostController::class, 'store']);
        Route::patch('/organizations/{organization}/rooms/{room}/curriculum-posts/{curriculumPost}', [CurriculumPostController::class, 'update']);
        Route::post('/organizations/{organization}/rooms/{room}/curriculum-posts/{curriculumPost}/publish', [CurriculumPostController::class, 'publish']);

        Route::get('/organizations/{organization}/children/{child}/appraisals', [AppraisalController::class, 'index']);
        Route::post('/organizations/{organization}/children/{child}/appraisals', [AppraisalController::class, 'store']);
        Route::patch('/organizations/{organization}/children/{child}/appraisals/{appraisal}', [AppraisalController::class, 'update']);
        Route::post('/organizations/{organization}/children/{child}/appraisals/{appraisal}/publish', [AppraisalController::class, 'publish']);
        Route::get('/organizations/{organization}/children/{child}/appraisals/{appraisal}/pdf', [AppraisalController::class, 'pdf']);

        Route::get('/organizations/{organization}/rooms/{room}/gallery-albums', [GalleryAlbumController::class, 'index']);
        Route::post('/organizations/{organization}/rooms/{room}/gallery-albums', [GalleryAlbumController::class, 'store']);
        Route::get('/organizations/{organization}/gallery-albums/{album}', [GalleryAlbumController::class, 'show']);
        Route::post('/organizations/{organization}/gallery-albums/{album}/release', [GalleryAlbumController::class, 'release']);
        Route::post('/organizations/{organization}/gallery-albums/{album}/items', [GalleryAlbumController::class, 'storeItem']);
        Route::get('/organizations/{organization}/gallery-items/{galleryItem}/file', [GalleryItemFileController::class, 'show']);
    });
});
