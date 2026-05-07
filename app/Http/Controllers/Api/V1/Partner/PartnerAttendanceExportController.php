<?php

namespace App\Http\Controllers\Api\V1\Partner;

use App\Http\Controllers\Controller;
use App\Models\AttendanceEvent;
use App\Models\Organization;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartnerAttendanceExportController extends Controller
{
    public function attendance(Request $request, Organization $organization): StreamedResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $query = AttendanceEvent::query()
            ->where('organization_id', $organization->id)
            ->with([
                'child:id,first_name,last_name',
                'branch:id,name',
                'room:id,name',
            ])
            ->orderBy('occurred_at');

        if (! empty($validated['from'])) {
            $query->whereDate('occurred_at', '>=', $validated['from']);
        }
        if (! empty($validated['to'])) {
            $query->whereDate('occurred_at', '<=', $validated['to']);
        }

        $filename = 'attendance-org-'.$organization->id.'-'.now()->format('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'id',
                'child_id',
                'child_first_name',
                'child_last_name',
                'event_type',
                'occurred_at',
                'branch',
                'room',
                'actor_role',
                'assisted_reason',
            ]);

            foreach ($query->cursor() as $e) {
                fputcsv($out, [
                    $e->id,
                    $e->child_id,
                    $e->child?->first_name,
                    $e->child?->last_name,
                    $e->event_type?->value ?? $e->event_type,
                    $e->occurred_at?->toIso8601String(),
                    $e->branch?->name,
                    $e->room?->name,
                    $e->actor_role?->value ?? $e->actor_role,
                    $e->assisted_reason,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
