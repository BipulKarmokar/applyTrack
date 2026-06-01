<?php

namespace App\Services;

use App\Models\ApplicationNote;
use App\Models\JobApplication;

class ApplicationTimelineService
{
    public function record(JobApplication $application, string $body): ApplicationNote
    {
        return $application->notes()->create([
            'user_id' => $application->user_id,
            'kind' => 'activity',
            'body' => $body,
        ]);
    }

    public function statusLabel(?string $status): string
    {
        return str($status ?: 'saved')->replace('_', ' ')->title()->toString();
    }
}
