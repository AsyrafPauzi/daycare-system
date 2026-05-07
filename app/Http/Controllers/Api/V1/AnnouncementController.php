<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('view', $organization);

        $user = $request->user();

        $query = Announcement::query()
            ->where('organization_id', $organization->id)
            ->whereNotNull('published_at')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at');

        if ($user->role === UserRole::Parent) {
            $this->scopeAnnouncementsForParent($query, $user, $organization);
        } elseif ($user->role === UserRole::SuperAdmin) {
            // no audience filter
        } elseif ($user->role->isSchoolStaff()) {
            $query->whereIn('audience', ['staff', 'parents', 'all']);
        } else {
            $query->whereRaw('1 = 0');
        }

        return response()->json(['data' => $query->limit(50)->get()]);
    }

    public function store(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('manageAnnouncements', $organization);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:16000'],
            'audience' => ['required', 'in:parents,staff,all'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:published_at'],
            'is_pinned' => ['sometimes', 'boolean'],
        ]);

        if (! empty($validated['branch_id'])) {
            abort_unless(
                \App\Models\Branch::query()->where('id', $validated['branch_id'])->where('organization_id', $organization->id)->exists(),
                404
            );
        }
        if (! empty($validated['room_id'])) {
            $room = \App\Models\Room::query()->findOrFail($validated['room_id']);
            abort_if($room->branch->organization_id !== $organization->id, 404);
            if (! empty($validated['branch_id']) && (int) $validated['branch_id'] !== (int) $room->branch_id) {
                abort(422, __('Room must belong to the selected branch.'));
            }
        }

        $announcement = Announcement::query()->create([
            'organization_id' => $organization->id,
            'branch_id' => $validated['branch_id'] ?? null,
            'room_id' => $validated['room_id'] ?? null,
            'author_id' => $request->user()->id,
            'title' => $validated['title'],
            'body' => $validated['body'],
            'audience' => $validated['audience'],
            'published_at' => $validated['published_at'] ?? now(),
            'expires_at' => $validated['expires_at'] ?? null,
            'is_pinned' => $validated['is_pinned'] ?? false,
        ]);

        return response()->json($announcement->load(['branch:id,name', 'room:id,name']), 201);
    }

    public function update(Request $request, Organization $organization, Announcement $announcement): JsonResponse
    {
        abort_if($announcement->organization_id !== $organization->id, 404);
        $this->authorize('update', $announcement);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'body' => ['sometimes', 'string', 'max:16000'],
            'audience' => ['sometimes', 'in:parents,staff,all'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'is_pinned' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('branch_id', $validated) && $validated['branch_id'] !== null) {
            abort_unless(
                \App\Models\Branch::query()->where('id', $validated['branch_id'])->where('organization_id', $organization->id)->exists(),
                404
            );
        }
        if (array_key_exists('room_id', $validated) && $validated['room_id'] !== null) {
            $room = \App\Models\Room::query()->findOrFail($validated['room_id']);
            abort_if($room->branch->organization_id !== $organization->id, 404);
        }

        $announcement->update($validated);

        return response()->json($announcement->fresh()->load(['branch:id,name', 'room:id,name']));
    }

    public function destroy(Request $request, Organization $organization, Announcement $announcement): JsonResponse
    {
        abort_if($announcement->organization_id !== $organization->id, 404);
        $this->authorize('delete', $announcement);

        $announcement->delete();

        return response()->json(['message' => 'Deleted']);
    }

    private function scopeAnnouncementsForParent(Builder $query, \App\Models\User $user, Organization $organization): void
    {
        $query->whereIn('audience', ['parents', 'all']);

        $guardian = $user->guardianProfile;
        if (! $guardian) {
            $query->whereRaw('1 = 0');

            return;
        }

        $pairs = $guardian->children()
            ->where('children.organization_id', $organization->id)
            ->with(['enrollments' => fn ($q) => $q->where('status', 'active')])
            ->get()
            ->flatMap(fn ($child) => $child->enrollments->map(fn ($e) => [
                'branch_id' => $e->branch_id,
                'room_id' => $e->room_id,
            ]))
            ->unique(fn ($p) => $p['branch_id'].'-'.$p['room_id']);

        $query->where(function (Builder $q) use ($pairs) {
            $q->where(function (Builder $q2) {
                $q2->whereNull('branch_id')->whereNull('room_id');
            });

            foreach ($pairs as $p) {
                $q->orWhere(function (Builder $q2) use ($p) {
                    $q2->where('branch_id', $p['branch_id'])->whereNull('room_id');
                    $q2->orWhere(function (Builder $q3) use ($p) {
                        $q3->where('branch_id', $p['branch_id'])->where('room_id', $p['room_id']);
                    });
                });
            }
        });
    }
}
