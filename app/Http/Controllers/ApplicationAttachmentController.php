<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreApplicationAttachmentRequest;
use App\Http\Requests\UpdateApplicationAttachmentRequest;
use App\Models\ApplicationAttachment;
use App\Models\JobApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationAttachmentController extends Controller
{
    public function store(StoreApplicationAttachmentRequest $request, JobApplication $application): RedirectResponse
    {
        $file = $request->file('file');
        $path = $file->store("application-attachments/{$application->id}");

        ApplicationAttachment::query()->create([
            'user_id' => $request->user()->id,
            'job_application_id' => $application->id,
            'category' => $request->validated('category'),
            'disk' => 'local',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
        ]);

        return back();
    }

    public function download(ApplicationAttachment $attachment): StreamedResponse
    {
        $this->authorize('view', $attachment);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    public function update(UpdateApplicationAttachmentRequest $request, ApplicationAttachment $attachment): RedirectResponse
    {
        $attachment->update($request->validated());

        return back();
    }

    public function destroy(ApplicationAttachment $attachment): RedirectResponse
    {
        $this->authorize('delete', $attachment);

        Storage::disk($attachment->disk)->delete($attachment->path);
        $attachment->delete();

        return back();
    }
}
