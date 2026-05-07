<?php

namespace App\Services;

use App\Enums\PublicationStatus;
use App\Models\Appraisal;
use App\Models\CurriculumPost;
use App\Models\DiaryEntry;
use Illuminate\Validation\ValidationException;

class PublicationWorkflowService
{
    public function publishDiary(DiaryEntry $entry): void
    {
        if ($entry->status === PublicationStatus::Published) {
            throw ValidationException::withMessages([
                'status' => [__('Already published.')],
            ]);
        }

        $entry->update([
            'status' => PublicationStatus::Published,
            'published_at' => now(),
        ]);
    }

    public function publishCurriculum(CurriculumPost $post): void
    {
        if ($post->status === PublicationStatus::Published) {
            throw ValidationException::withMessages([
                'status' => [__('Already published.')],
            ]);
        }

        $post->update([
            'status' => PublicationStatus::Published,
            'published_at' => now(),
        ]);
    }

    public function publishAppraisal(Appraisal $appraisal): void
    {
        if ($appraisal->status === PublicationStatus::Published) {
            throw ValidationException::withMessages([
                'status' => [__('Already published.')],
            ]);
        }

        $hash = hash('sha256', implode('|', [
            (string) $appraisal->child_id,
            $appraisal->period_label,
            $appraisal->body,
            now()->toIso8601String(),
        ]));

        $appraisal->update([
            'status' => PublicationStatus::Published,
            'published_at' => now(),
            'content_hash' => $hash,
        ]);
    }
}
