<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AttendanceEventType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AttendanceEvent;
use App\Models\Child;
use App\Models\Organization;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceEventController extends Controller
{
    public function __construct(
        private AttendanceService $attendanceService
    ) {}

    public function index(Request $request, Organization $organization, Child $child): JsonResponse
    {
        $this->authorize('view', $organization);
        abort_if($child->organization_id !== $organization->id, 404);
        $this->authorize('viewAttendance', $child);

        $perPage = min((int) $request->query('per_page', 30), 100);

        $paginator = AttendanceEvent::query()
            ->where('child_id', $child->id)
            ->with(['actor:id,name,email', 'branch:id,name', 'room:id,name'])
            ->orderByDesc('occurred_at')
            ->paginate($perPage);

        return response()->json($paginator);
    }

    public function store(Request $request, Organization $organization, Child $child): JsonResponse
    {
        $this->authorize('view', $organization);
        abort_if($child->organization_id !== $organization->id, 404);
        $this->authorize('recordAttendance', $child);

        $user = $request->user();
        $staffActor = in_array($user->role, [
            UserRole::Teacher,
            UserRole::CenterAdmin,
            UserRole::BranchAdmin,
        ], true);

        $validated = $request->validate([
            'event_type' => ['required', 'in:check_in,check_out'],
            'occurred_at' => ['nullable', 'date'],
            'assisted_reason' => [$staffActor ? 'required' : 'nullable', 'string', 'max:500'],
        ]);

        if ($user->role === UserRole::Parent) {
            $request->merge(['assisted_reason' => null]);
        }

        $type = AttendanceEventType::from($validated['event_type']);
        $occurredAt = isset($validated['occurred_at'])
            ? Carbon::parse($validated['occurred_at'])
            : now();

        $this->attendanceService->assertValidSequence($child, $type, $occurredAt);

        $enrollment = $child->enrollments()->where('status', 'active')->firstOrFail();

        $event = AttendanceEvent::query()->create([
            'organization_id' => $organization->id,
            'child_id' => $child->id,
            'branch_id' => $enrollment->branch_id,
            'room_id' => $enrollment->room_id,
            'actor_user_id' => $user->id,
            'actor_role' => $user->role,
            'event_type' => $type,
            'occurred_at' => $occurredAt,
            'assisted_reason' => $staffActor ? ($validated['assisted_reason'] ?? null) : null,
        ]);

        $event->load(['actor:id,name,email', 'branch:id,name', 'room:id,name']);

        return response()->json($event, 201);
    }
}
