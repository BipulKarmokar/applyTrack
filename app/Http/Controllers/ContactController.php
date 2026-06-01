<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Http\Requests\UpdateContactRequest;
use App\Models\Contact;
use App\Models\JobApplication;
use Illuminate\Http\RedirectResponse;

class ContactController extends Controller
{
    public function store(StoreContactRequest $request, JobApplication $application): RedirectResponse
    {
        $application->contacts()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
            'company_id' => $application->company_id,
        ]);

        return back();
    }

    public function update(UpdateContactRequest $request, Contact $contact): RedirectResponse
    {
        $contact->update($request->validated());

        return back();
    }
}
