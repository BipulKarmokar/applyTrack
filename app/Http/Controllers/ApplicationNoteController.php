<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreApplicationNoteRequest;
use App\Http\Requests\UpdateApplicationNoteRequest;
use App\Models\ApplicationNote;
use App\Models\JobApplication;
use Illuminate\Http\RedirectResponse;

class ApplicationNoteController extends Controller
{
    public function store(StoreApplicationNoteRequest $request, JobApplication $application): RedirectResponse
    {
        $application->notes()->create([
            'user_id' => $request->user()->id,
            'kind' => $request->validated('kind') ?? 'note',
            'body' => $request->validated('body'),
        ]);

        return back();
    }

    public function update(UpdateApplicationNoteRequest $request, ApplicationNote $note): RedirectResponse
    {
        $note->update([
            'kind' => $request->validated('kind') ?? 'note',
            'body' => $request->validated('body'),
        ]);

        return back();
    }
}
