<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\ConsentRecord;
use App\Models\ConsentType;
use App\Models\Organization;
use App\Policies\ConsentRecordPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChildConsentRecordController extends Controller
{
    public function index(Request $request, Organization $organization, Child $child): JsonResponse
    {
        abort_if($child->organization_id !== $organization->id, 404);
        abort_unless(app(ConsentRecordPolicy::class)->manageForChild($request->user(), $child), 403);

        $guardian = $request->user()->guardianProfile;
        abort_unless($guardian, 403);

        $records = ConsentRecord::query()
            ->where('child_id', $child->id)
            ->where('guardian_id', $guardian->id)
            ->with('consentType')
            ->get();

        return response()->json(['data' => $records]);
    }

    public function upsert(Request $request, Organization $organization, Child $child): JsonResponse
    {
        abort_if($child->organization_id !== $organization->id, 404);
        abort_unless(app(ConsentRecordPolicy::class)->manageForChild($request->user(), $child), 403);

        $validated = $request->validate([
            'consent_type_id' => ['required', 'exists:consent_types,id'],
            'granted' => ['required', 'boolean'],
        ]);

        $type = ConsentType::query()->findOrFail($validated['consent_type_id']);
        abort_if($type->organization_id !== $organization->id, 404);

        $guardian = $request->user()->guardianProfile;
        abort_unless($guardian, 403);

        $record = ConsentRecord::query()->updateOrCreate(
            [
                'consent_type_id' => $type->id,
                'child_id' => $child->id,
                'guardian_id' => $guardian->id,
            ],
            $validated['granted']
                ? ['granted_at' => now(), 'withdrawn_at' => null]
                : ['withdrawn_at' => now()]
        );

        return response()->json($record->load('consentType'));
    }
}
