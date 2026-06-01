<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInterviewRequest;
use App\Http\Requests\UpdateInterviewRequest;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Services\ApplicationTimelineService;
use Illuminate\Http\RedirectResponse;

class InterviewController extends Controller
{
    public function __construct(private readonly ApplicationTimelineService $timeline) {}

    public function store(StoreInterviewRequest $request, JobApplication $application): RedirectResponse
    {
        $interview = $application->interviews()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        $this->timeline->record(
            $application,
            'Interview scheduled: '.str($interview->type)->replace('_', ' ')->title().' on '.$interview->scheduled_at?->format('M j, Y g:i A').'.'
        );

        return back();
    }

    public function update(UpdateInterviewRequest $request, Interview $interview): RedirectResponse
    {
        $previousOutcome = $interview->outcome;
        $interview->update($request->validated());

        if ($previousOutcome !== $interview->outcome) {
            $this->timeline->record(
                $interview->application,
                'Interview outcome changed to '.str($interview->outcome ?: 'pending')->title().'.'
            );
        }

        return back();
    }
}
