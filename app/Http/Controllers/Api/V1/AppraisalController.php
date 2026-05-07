<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Appraisal;
use App\Models\Child;
use App\Models\Organization;
use App\Policies\AppraisalPolicy;
use App\Services\PublicationWorkflowService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AppraisalController extends Controller
{
    public function __construct(
        private PublicationWorkflowService $publication
    ) {}

    public function index(Request $request, Organization $organization, Child $child): JsonResponse
    {
        abort_if($child->organization_id !== $organization->id, 404);
        $this->authorize('view', $organization);

        $rows = Appraisal::query()
            ->where('child_id', $child->id)
            ->with(['author:id,name'])
            ->orderByDesc('created_at')
            ->get()
            ->filter(fn (Appraisal $a) => $request->user()->can('view', $a))
            ->values();

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request, Organization $organization, Child $child): JsonResponse
    {
        abort_if($child->organization_id !== $organization->id, 404);
        abort_unless(app(AppraisalPolicy::class)->create($request->user(), $child), 403);

        $validated = $request->validate([
            'period_label' => ['required', 'string', 'max:128'],
            'body' => ['required', 'string', 'max:32000'],
        ]);

        $appraisal = Appraisal::query()->create([
            'organization_id' => $organization->id,
            'child_id' => $child->id,
            'author_id' => $request->user()->id,
            'period_label' => $validated['period_label'],
            'body' => $validated['body'],
            'status' => PublicationStatus::Draft,
        ]);

        return response()->json($appraisal->load('author:id,name'), 201);
    }

    public function update(Request $request, Organization $organization, Child $child, Appraisal $appraisal): JsonResponse
    {
        abort_if($child->organization_id !== $organization->id || $appraisal->child_id !== $child->id, 404);
        $this->authorize('update', $appraisal);

        $validated = $request->validate([
            'period_label' => ['sometimes', 'string', 'max:128'],
            'body' => ['sometimes', 'string', 'max:32000'],
        ]);

        $appraisal->update($validated);

        return response()->json($appraisal->fresh()->load('author:id,name'));
    }

    public function publish(Request $request, Organization $organization, Child $child, Appraisal $appraisal): JsonResponse
    {
        abort_if($child->organization_id !== $organization->id || $appraisal->child_id !== $child->id, 404);
        $this->authorize('publish', $appraisal);

        $this->publication->publishAppraisal($appraisal->fresh());

        return response()->json($appraisal->fresh());
    }

    public function pdf(Request $request, Organization $organization, Child $child, Appraisal $appraisal): Response
    {
        abort_if($child->organization_id !== $organization->id || $appraisal->child_id !== $child->id, 404);
        $this->authorize('viewPdf', $appraisal);

        $appraisal->load(['child', 'organization']);

        return Pdf::loadView('pdfs.appraisal', ['appraisal' => $appraisal])
            ->stream('appraisal-'.$appraisal->id.'.pdf');
    }
}
