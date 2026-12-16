<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    /**
     * A single overview payload rather than several small endpoints — the Reports screen renders
     * all of this at once, and the organization's ticket volume is small enough that computing it
     * in PHP (rather than DB-specific date-truncation SQL) is simpler and portable.
     */
    public function getOverview(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('reports.view'), 403);

        $organization = $this->currentOrganization($request);
        $tickets = $organization->tickets();

        $byStatus = (clone $tickets)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $byPriority = (clone $tickets)->selectRaw('priority, count(*) as total')->groupBy('priority')->pluck('total', 'priority');

        $byCategory = (clone $tickets)->with('category:id,name,color')
            ->selectRaw('category_id, count(*) as total')
            ->whereNotNull('category_id')
            ->groupBy('category_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->category?->name ?? 'Unknown',
                'color' => $row->category?->color,
                'total' => $row->total,
            ]);

        $since = Carbon::now()->subDays(13)->startOfDay();
        $createdDates = (clone $tickets)->where('created_at', '>=', $since)->pluck('created_at');
        $createdByDay = collect(range(0, 13))->map(function ($offset) use ($since, $createdDates) {
            $day = $since->copy()->addDays($offset);

            return [
                'date' => $day->toDateString(),
                'total' => $createdDates->filter(fn ($date) => $date->isSameDay($day))->count(),
            ];
        });

        $resolved = (clone $tickets)->whereNotNull('resolved_at')->get(['created_at', 'resolved_at', 'first_response_at']);
        $avgResolutionHours = $resolved->isEmpty()
            ? null
            : round($resolved->avg(fn ($t) => $t->created_at->diffInMinutes($t->resolved_at)) / 60, 1);

        $responded = $resolved->filter(fn ($t) => $t->first_response_at);
        $avgFirstResponseHours = $responded->isEmpty()
            ? null
            : round($responded->avg(fn ($t) => $t->created_at->diffInMinutes($t->first_response_at)) / 60, 1);

        return response()->json(['data' => [
            'total_tickets' => (clone $tickets)->count(),
            'by_status' => $byStatus,
            'by_priority' => $byPriority,
            'top_categories' => $byCategory,
            'created_last_14_days' => $createdByDay,
            'avg_resolution_hours' => $avgResolutionHours,
            'avg_first_response_hours' => $avgFirstResponseHours,
        ]]);
    }
}
