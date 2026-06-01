<?php

namespace App\Services;

use App\Models\ApplicationTask;

class TaskCompletionService
{
    public function __construct(private readonly ApplicationTimelineService $timeline) {}

    public function complete(ApplicationTask $task): ApplicationTask
    {
        if ($task->completed_at === null) {
            $task->completed_at = now();
            $task->save();

            $this->timeline->record($task->application, 'Task completed: '.$task->title.'.');
        }

        return $task;
    }
}
