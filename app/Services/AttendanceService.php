<?php

namespace App\Services;

use App\Enums\AttendanceEventType;
use App\Models\AttendanceEvent;
use App\Models\Child;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function assertValidSequence(Child $child, AttendanceEventType $type, Carbon $occurredAt): void
    {
        $start = $occurredAt->copy()->startOfDay();
        $end = $occurredAt->copy()->endOfDay();

        $last = AttendanceEvent::query()
            ->where('child_id', $child->id)
            ->whereBetween('occurred_at', [$start, $end])
            ->orderByDesc('occurred_at')
            ->first();

        if ($type === AttendanceEventType::CheckIn) {
            if ($last && $last->event_type === AttendanceEventType::CheckIn) {
                throw ValidationException::withMessages([
                    'event_type' => [__('This child is already checked in for this day. Check out first.')],
                ]);
            }
        }

        if ($type === AttendanceEventType::CheckOut) {
            if (! $last || $last->event_type !== AttendanceEventType::CheckIn) {
                throw ValidationException::withMessages([
                    'event_type' => [__('Check-out requires an open check-in for this day.')],
                ]);
            }
        }
    }
}
