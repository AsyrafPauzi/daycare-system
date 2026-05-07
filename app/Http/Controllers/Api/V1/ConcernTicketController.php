<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ConcernTicketStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\ConcernTicket;
use App\Models\Organization;
use App\Services\ConcernTicketWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ConcernTicketController extends Controller
{
    public function __construct(
        private ConcernTicketWorkflowService $workflow
    ) {}

    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('view', $organization);

        $user = $request->user();
        $query = ConcernTicket::query()
            ->where('organization_id', $organization->id)
            ->with(['child:id,first_name,last_name', 'createdBy:id,name', 'assignedTo:id,name'])
            ->orderByDesc('created_at');

        if ($user->role === UserRole::Parent) {
            $query->where('created_by_user_id', $user->id);
        } elseif (! in_array($user->role, [
            UserRole::CenterAdmin,
            UserRole::BranchAdmin,
            UserRole::Registrar,
        ], true)) {
            abort(403);
        }

        return response()->json(['data' => $query->limit(100)->get()]);
    }

    public function store(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('createConcernTicket', $organization);

        $validated = $request->validate([
            'child_id' => ['required', 'exists:children,id'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:8000'],
        ]);

        $child = Child::query()->findOrFail($validated['child_id']);
        abort_if($child->organization_id !== $organization->id, 404);

        $guardian = $request->user()->guardianProfile;
        abort_unless(
            $guardian && $guardian->children()->where('children.id', $child->id)->exists(),
            403
        );

        $ticket = ConcernTicket::query()->create([
            'organization_id' => $organization->id,
            'child_id' => $child->id,
            'created_by_user_id' => $request->user()->id,
            'status' => ConcernTicketStatus::Open,
            'subject' => $validated['subject'],
            'body' => $validated['body'],
        ]);

        return response()->json($ticket->load(['child:id,first_name,last_name']), 201);
    }

    public function show(Request $request, Organization $organization, ConcernTicket $ticket): JsonResponse
    {
        abort_if($ticket->organization_id !== $organization->id, 404);
        $this->authorize('view', $ticket);

        return response()->json(
            $ticket->load(['child:id,first_name,last_name', 'createdBy:id,name', 'assignedTo:id,name'])
        );
    }

    public function update(Request $request, Organization $organization, ConcernTicket $ticket): JsonResponse
    {
        abort_if($ticket->organization_id !== $organization->id, 404);
        $this->authorize('update', $ticket);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(ConcernTicketStatus::class)],
            'assigned_to_user_id' => ['nullable', 'exists:users,id'],
        ]);

        if (isset($validated['assigned_to_user_id'])) {
            $assignee = \App\Models\User::query()->findOrFail($validated['assigned_to_user_id']);
            abort_if($assignee->organization_id !== $organization->id, 404);
            $ticket->update(['assigned_to_user_id' => $assignee->id]);
        }

        $nextStatus = ConcernTicketStatus::from($validated['status']);
        $this->workflow->applyStatus($ticket->fresh(), $nextStatus);

        return response()->json($ticket->fresh()->load(['assignedTo:id,name']));
    }
}
