<?php

namespace App\Services;

use App\Enums\MessageThreadStatus;
use App\Models\Child;
use App\Models\MessageThread;
use App\Models\Organization;
use App\Models\ThreadMessage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MessageThreadService
{
    public function createThread(
        Organization $organization,
        Child $child,
        User $creator,
        ?string $subject,
        string $firstMessageBody
    ): MessageThread {
        return DB::transaction(function () use ($organization, $child, $creator, $subject, $firstMessageBody) {
            $thread = MessageThread::query()->create([
                'organization_id' => $organization->id,
                'child_id' => $child->id,
                'created_by_user_id' => $creator->id,
                'subject' => $subject,
                'status' => MessageThreadStatus::Open,
            ]);

            $this->syncParticipants($thread, $child, $creator);

            ThreadMessage::query()->create([
                'message_thread_id' => $thread->id,
                'user_id' => $creator->id,
                'body' => $firstMessageBody,
            ]);

            return $thread->fresh(['participants', 'messages']);
        });
    }

    public function syncParticipants(MessageThread $thread, Child $child, User $creator): void
    {
        $ids = collect([$creator->id]);

        $child->loadMissing('guardians');
        foreach ($child->guardians as $g) {
            if ($g->user_id) {
                $ids->push($g->user_id);
            }
        }

        foreach ($child->enrollments()->where('status', 'active')->with('room.teachers')->get() as $enrollment) {
            foreach ($enrollment->room?->teachers ?? [] as $teacher) {
                $ids->push($teacher->id);
            }
        }

        $thread->participants()->sync($ids->unique()->values()->all());
    }

    public function addMessage(MessageThread $thread, User $user, string $body): ThreadMessage
    {
        return ThreadMessage::query()->create([
            'message_thread_id' => $thread->id,
            'user_id' => $user->id,
            'body' => $body,
        ]);
    }
}
