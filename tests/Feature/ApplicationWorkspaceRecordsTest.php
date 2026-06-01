<?php

namespace Tests\Feature;

use App\Models\ApplicationNote;
use App\Models\ApplicationTask;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationWorkspaceRecordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_add_notes_contacts_interviews_and_tasks_to_an_application(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create(['name' => 'Northstar Labs']);
        $application = JobApplication::factory()->for($user)->for($company, 'company')->create();

        $this->actingAs($user)->post("/applications/{$application->id}/notes", [
            'kind' => 'note',
            'body' => 'Recruiter emphasized product sense and Vue experience.',
        ])->assertRedirect();

        $this->actingAs($user)->post("/applications/{$application->id}/contacts", [
            'name' => 'Avery Recruiter',
            'title' => 'Technical Recruiter',
            'email' => 'avery@example.com',
            'phone' => '+1 555 111 2222',
            'linkedin_url' => 'https://www.linkedin.com/in/avery',
            'notes' => 'Prefers concise follow-up emails.',
        ])->assertRedirect();

        $this->actingAs($user)->post("/applications/{$application->id}/interviews", [
            'type' => 'technical',
            'scheduled_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'location' => 'Zoom',
            'outcome' => 'pending',
            'notes' => 'Prepare Laravel policy examples.',
        ])->assertRedirect();

        $this->actingAs($user)->post("/applications/{$application->id}/tasks", [
            'title' => 'Send portfolio link',
            'priority' => 'high',
            'due_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'notes' => 'Include ApplyTrack CRM screenshots.',
        ])->assertRedirect();

        $this->assertDatabaseHas('application_notes', [
            'user_id' => $user->id,
            'job_application_id' => $application->id,
            'body' => 'Recruiter emphasized product sense and Vue experience.',
        ]);
        $this->assertDatabaseHas('contacts', [
            'user_id' => $user->id,
            'company_id' => $company->id,
            'job_application_id' => $application->id,
            'email' => 'avery@example.com',
        ]);
        $this->assertDatabaseHas('interviews', [
            'user_id' => $user->id,
            'job_application_id' => $application->id,
            'type' => 'technical',
        ]);
        $this->assertDatabaseHas('application_tasks', [
            'user_id' => $user->id,
            'job_application_id' => $application->id,
            'title' => 'Send portfolio link',
            'priority' => 'high',
        ]);
    }

    public function test_nested_records_cannot_be_added_to_another_users_application(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $application = JobApplication::factory()->for($owner)->create();

        $this->actingAs($otherUser)->post("/applications/{$application->id}/notes", [
            'body' => 'Not allowed',
        ])->assertForbidden();

        $this->actingAs($otherUser)->post("/applications/{$application->id}/contacts", [
            'name' => 'Not Allowed',
        ])->assertForbidden();

        $this->actingAs($otherUser)->post("/applications/{$application->id}/interviews", [
            'type' => 'phone_screen',
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ])->assertForbidden();

        $this->actingAs($otherUser)->post("/applications/{$application->id}/tasks", [
            'title' => 'Not allowed',
        ])->assertForbidden();
    }

    public function test_workspace_record_validation_errors_are_returned(): void
    {
        $user = User::factory()->create();
        $application = JobApplication::factory()->for($user)->create();

        $this->actingAs($user)->post("/applications/{$application->id}/notes", [
            'body' => '',
        ])->assertSessionHasErrors('body');

        $this->actingAs($user)->post("/applications/{$application->id}/contacts", [
            'name' => '',
            'email' => 'not-an-email',
            'linkedin_url' => 'not-a-url',
        ])->assertSessionHasErrors(['name', 'email', 'linkedin_url']);

        $this->actingAs($user)->post("/applications/{$application->id}/interviews", [
            'type' => '',
            'scheduled_at' => '',
        ])->assertSessionHasErrors(['type', 'scheduled_at']);

        $this->actingAs($user)->post("/applications/{$application->id}/tasks", [
            'title' => '',
            'priority' => 'urgent-ish',
        ])->assertSessionHasErrors(['title', 'priority']);
    }

    public function test_owner_can_delete_and_complete_workspace_records(): void
    {
        $user = User::factory()->create();
        $task = ApplicationTask::factory()->for($user)->create(['completed_at' => null]);

        $this->actingAs($user)
            ->patch("/tasks/{$task->id}/complete")
            ->assertRedirect();

        $this->assertNotNull($task->fresh()->completed_at);

        $this->actingAs($user)
            ->delete("/tasks/{$task->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('application_tasks', [
            'id' => $task->id,
        ]);
    }

    public function test_owner_can_update_workspace_records_inline(): void
    {
        $user = User::factory()->create();
        $application = JobApplication::factory()->for($user)->create();
        $note = ApplicationNote::factory()->for($user)->for($application, 'application')->create();
        $contact = Contact::factory()->for($user)->for($application, 'application')->create();
        $interview = Interview::factory()->for($user)->for($application, 'application')->create();
        $task = ApplicationTask::factory()->for($user)->for($application, 'application')->create();

        $this->actingAs($user)->patch("/notes/{$note->id}", [
            'kind' => 'note',
            'body' => 'Updated recruiter feedback.',
        ])->assertRedirect();

        $this->actingAs($user)->patch("/contacts/{$contact->id}", [
            'name' => 'Updated Recruiter',
            'title' => 'Lead Recruiter',
            'email' => 'updated@example.com',
            'phone' => '+1 555 999 1111',
        ])->assertRedirect();

        $this->actingAs($user)->patch("/interviews/{$interview->id}", [
            'type' => 'final',
            'scheduled_at' => now()->addWeek()->format('Y-m-d H:i:s'),
            'location' => 'Google Meet',
            'outcome' => 'passed',
        ])->assertRedirect();

        $this->actingAs($user)->patch("/tasks/{$task->id}", [
            'title' => 'Updated follow-up',
            'priority' => 'low',
            'status' => 'completed',
            'due_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $this->assertDatabaseHas('application_notes', ['id' => $note->id, 'body' => 'Updated recruiter feedback.']);
        $this->assertDatabaseHas('contacts', ['id' => $contact->id, 'name' => 'Updated Recruiter']);
        $this->assertDatabaseHas('interviews', ['id' => $interview->id, 'type' => 'final', 'outcome' => 'passed']);
        $this->assertDatabaseHas('application_tasks', ['id' => $task->id, 'title' => 'Updated follow-up', 'priority' => 'low']);
        $this->assertNotNull($task->fresh()->completed_at);

        $this->actingAs($user)->patch("/tasks/{$task->id}", [
            'title' => 'Updated follow-up',
            'priority' => 'low',
            'status' => 'open',
            'due_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $this->assertNull($task->fresh()->completed_at);
    }

    public function test_workspace_records_cannot_be_updated_by_another_user(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $application = JobApplication::factory()->for($owner)->create();
        $note = ApplicationNote::factory()->for($owner)->for($application, 'application')->create();
        $contact = Contact::factory()->for($owner)->for($application, 'application')->create();
        $interview = Interview::factory()->for($owner)->for($application, 'application')->create();
        $task = ApplicationTask::factory()->for($owner)->for($application, 'application')->create();

        $this->actingAs($otherUser)->patch("/notes/{$note->id}", [
            'kind' => 'note',
            'body' => 'Not allowed',
        ])->assertForbidden();

        $this->actingAs($otherUser)->patch("/contacts/{$contact->id}", [
            'name' => 'Not Allowed',
        ])->assertForbidden();

        $this->actingAs($otherUser)->patch("/interviews/{$interview->id}", [
            'type' => 'technical',
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ])->assertForbidden();

        $this->actingAs($otherUser)->patch("/tasks/{$task->id}", [
            'title' => 'Not allowed',
        ])->assertForbidden();

        $this->actingAs($otherUser)
            ->patch("/tasks/{$task->id}/complete")
            ->assertForbidden();
    }
}
