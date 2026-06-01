<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreApplicationTaskRequest;
use App\Http\Requests\UpdateApplicationTaskRequest;
use App\Models\ApplicationTask;
use App\Models\JobApplication;
use App\Services\ApplicationTimelineService;
use App\Services\TaskCompletionService;
use Illuminate\Http\RedirectResponse;

class ApplicationTaskController extends Controller
{
    public function __construct(private readonly ApplicationTimelineService $timeline) {}

    public function store(StoreApplicationTaskRequest $request, JobApplication $application): RedirectResponse
    {
        $task = $application->tasks()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
            'priority' => $request->validated('priority') ?? 'medium',
        ]);

        $this->timeline->record($application, 'Task added: '.$task->title.'.');

        return back();
    }

    public function update(UpdateApplicationTaskRequest $request, ApplicationTask $task): RedirectResponse
    {
        $data = $request->validated();
        $status = $data['status'] ?? null;
        unset($data['status']);
        $wasCompleted = $task->completed_at !== null;

        $task->update([
            ...$data,
            'priority' => $data['priority'] ?? 'medium',
            'completed_at' => match ($status) {
                'completed' => $task->completed_at ?? now(),
                'open' => null,
                default => $task->completed_at,
            },
        ]);

        $isCompleted = $task->completed_at !== null;

        if ($wasCompleted !== $isCompleted) {
            $this->timeline->record(
                $task->application,
                ($isCompleted ? 'Task completed: ' : 'Task reopened: ').$task->title.'.'
            );
        }

        return back();
    }

    public function complete(ApplicationTask $task, TaskCompletionService $taskCompletionService): RedirectResponse
    {
        $this->authorize('update', $task);

        $taskCompletionService->complete($task);

        return back();
    }

    public function destroy(ApplicationTask $task): RedirectResponse
    {
        $this->authorize('delete', $task);

        $task->delete();

        return back();
    }
}
