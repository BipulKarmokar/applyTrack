<?php

namespace App\Http\Controllers;

use App\Models\ApplicationNote;
use App\Models\ApplicationTask;
use App\Models\Interview;
use App\Models\JobApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $applications = JobApplication::query()->whereBelongsTo($user);
        $totalApplications = (clone $applications)->count();
        $responses = (clone $applications)->whereNotNull('response_received_at')->count();
        $statusCounts = (clone $applications)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return Inertia::render('Dashboard', [
            'metrics' => [
                'activeApplications' => (clone $applications)
                    ->whereIn('status', JobApplication::ACTIVE_STATUSES)
                    ->count(),
                'interviewsThisWeek' => Interview::query()
                    ->whereBelongsTo($user)
                    ->whereBetween('scheduled_at', [now(), now()->addWeek()])
                    ->count(),
                'overdueTasks' => ApplicationTask::query()
                    ->whereBelongsTo($user)
                    ->whereNull('completed_at')
                    ->where('due_at', '<', now())
                    ->count(),
                'responseRate' => $totalApplications === 0 ? 0 : (int) round(($responses / $totalApplications) * 100),
            ],
            'statusBreakdown' => collect(JobApplication::STATUSES)
                ->map(fn (string $status): array => [
                    'status' => $status,
                    'label' => str($status)->replace('_', ' ')->title()->toString(),
                    'count' => (int) ($statusCounts[$status] ?? 0),
                ])
                ->values(),
            'upcomingInterviews' => Interview::query()
                ->whereBelongsTo($user)
                ->with(['application.company'])
                ->whereBetween('scheduled_at', [now(), now()->addWeek()])
                ->orderBy('scheduled_at')
                ->limit(5)
                ->get()
                ->map(fn (Interview $interview): array => [
                    'id' => $interview->id,
                    'type' => $interview->type,
                    'scheduled_at' => $interview->scheduled_at?->toDateTimeString(),
                    'location' => $interview->location,
                    'application' => [
                        'id' => $interview->application?->id,
                        'title' => $interview->application?->title,
                        'company' => $interview->application?->company?->name,
                    ],
                ]),
            'overdueTasks' => ApplicationTask::query()
                ->whereBelongsTo($user)
                ->with(['application.company'])
                ->whereNull('completed_at')
                ->where('due_at', '<', now())
                ->orderBy('due_at')
                ->limit(5)
                ->get()
                ->map(fn (ApplicationTask $task): array => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'priority' => $task->priority,
                    'due_at' => $task->due_at?->toDateTimeString(),
                    'application' => [
                        'id' => $task->application?->id,
                        'title' => $task->application?->title,
                        'company' => $task->application?->company?->name,
                    ],
                ]),
            'recentActivity' => $this->recentActivity($request),
        ]);
    }

    private function recentActivity(Request $request): Collection
    {
        return ApplicationNote::query()
            ->whereBelongsTo($request->user())
            ->where('kind', 'activity')
            ->with(['application.company'])
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (ApplicationNote $activity): array => [
                'id' => $activity->id,
                'application_id' => $activity->application?->id,
                'title' => $activity->application?->title,
                'status' => $activity->application?->status,
                'company' => $activity->application?->company?->name,
                'updated_at' => $activity->created_at?->toDateTimeString(),
                'description' => $activity->body,
            ]);
    }
}
