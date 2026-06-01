<?php

namespace App\Services;

use App\Models\JobApplication;
use Illuminate\Support\Facades\DB;

class ApplicationStatusService
{
    public function __construct(private readonly ApplicationTimelineService $timeline) {}

    public function updateStatus(JobApplication $application, string $status, array $orderedIds = []): JobApplication
    {
        return DB::transaction(function () use ($application, $status, $orderedIds): JobApplication {
            $previousStatus = $application->status;

            $application->status = $status;

            if ($application->response_received_at === null && in_array($status, ['screening', 'interviewing', 'offer', 'rejected'], true)) {
                $application->response_received_at = now();
            }

            if ($orderedIds === [] && $previousStatus !== $status) {
                $application->sort_order = $this->nextSortOrder($application, $status);
            }

            $application->save();

            if ($previousStatus !== $status) {
                $this->timeline->record(
                    $application,
                    'Moved from '.$this->timeline->statusLabel($previousStatus).' to '.$this->timeline->statusLabel($status).'.'
                );
            }

            if ($orderedIds !== []) {
                $this->reorderColumn($application, $status, $orderedIds);
            }

            return $application->refresh();
        });
    }

    private function nextSortOrder(JobApplication $application, string $status): int
    {
        return ((int) JobApplication::query()
            ->where('user_id', $application->user_id)
            ->where('status', $status)
            ->max('sort_order')) + 1;
    }

    private function reorderColumn(JobApplication $application, string $status, array $orderedIds): void
    {
        $orderedIds = collect($orderedIds)
            ->map(fn ($id): int => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if (! $orderedIds->contains($application->id)) {
            $orderedIds->push($application->id);
        }

        $applications = JobApplication::query()
            ->where('user_id', $application->user_id)
            ->whereIn('id', $orderedIds)
            ->get()
            ->keyBy('id');

        $position = 1;

        foreach ($orderedIds as $id) {
            $target = $applications->get($id);

            if (! $target) {
                continue;
            }

            if ($target->id !== $application->id && $target->status !== $status) {
                continue;
            }

            $target->forceFill([
                'status' => $status,
                'sort_order' => $position,
            ])->save();

            $position++;
        }
    }
}
