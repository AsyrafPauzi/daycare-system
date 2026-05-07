<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\MessageThread;
use App\Models\Organization;
use App\Policies\MessageThreadPolicy;
use App\Services\MessageThreadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageThreadController extends Controller
{
    public function __construct(
        private MessageThreadService $threads
    ) {}

    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('view', $organization);
        $this->authorize('useMessageThreads', $organization);

        $user = $request->user();

        $data = MessageThread::query()
            ->where('organization_id', $organization->id)
            ->whereHas('participants', fn ($q) => $q->where('users.id', $user->id))
            ->with(['child:id,first_name,last_name', 'createdBy:id,name'])
            ->withCount('messages')
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get();

        return response()->json(['data' => $data]);
    }

    public function store(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('useMessageThreads', $organization);

        $validated = $request->validate([
            'child_id' => ['required', 'exists:children,id'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:8000'],
        ]);

        $child = Child::query()->findOrFail($validated['child_id']);
        abort_if($child->organization_id !== $organization->id, 404);

        $policy = app(MessageThreadPolicy::class);
        abort_unless($policy->create($request->user(), $organization), 403);
        abort_unless($policy->startOnChild($request->user(), $child), 403);

        $thread = $this->threads->createThread(
            $organization,
            $child,
            $request->user(),
            $validated['subject'] ?? null,
            $validated['message']
        );

        return response()->json($thread, 201);
    }

    public function show(Request $request, Organization $organization, MessageThread $thread): JsonResponse
    {
        abort_if($thread->organization_id !== $organization->id, 404);
        $this->authorize('view', $thread);

        return response()->json(
            $thread->load([
                'child:id,first_name,last_name',
                'createdBy:id,name',
                'participants:id,name',
                'messages' => fn ($q) => $q->with('user:id,name')->orderBy('created_at')->limit(100),
            ])
        );
    }

    public function storeMessage(Request $request, Organization $organization, MessageThread $thread): JsonResponse
    {
        abort_if($thread->organization_id !== $organization->id, 404);
        $this->authorize('postMessage', $thread);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:8000'],
        ]);

        $message = $this->threads->addMessage($thread, $request->user(), $validated['body']);

        return response()->json($message->load('user:id,name'), 201);
    }
}
