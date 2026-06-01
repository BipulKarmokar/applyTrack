<?php

namespace Tests\Feature;

use App\Models\ApplicationAttachment;
use App\Models\ApplicationTask;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CrmBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_an_application_with_a_company(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/applications', [
            'company_name' => 'Northstar Labs',
            'title' => 'Product Engineer',
            'status' => 'applied',
            'source' => 'LinkedIn',
            'employment_type' => 'Full-time',
            'location' => 'Remote',
            'applied_at' => now()->toDateString(),
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('companies', [
            'user_id' => $user->id,
            'name' => 'Northstar Labs',
        ]);

        $this->assertDatabaseHas('job_applications', [
            'user_id' => $user->id,
            'title' => 'Product Engineer',
            'status' => 'applied',
        ]);

        $this->assertDatabaseHas('application_notes', [
            'user_id' => $user->id,
            'kind' => 'activity',
            'body' => 'Application created in Applied.',
        ]);
    }

    public function test_application_creation_requires_valid_data(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/applications', [
            'company_name' => '',
            'title' => '',
            'status' => 'not-a-real-status',
        ]);

        $response->assertSessionHasErrors(['company_name', 'title', 'status']);
    }

    public function test_user_cannot_access_or_mutate_another_users_application(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $application = JobApplication::factory()->for($owner)->create();

        $this->actingAs($otherUser)->get("/applications/{$application->id}")->assertForbidden();
        $this->actingAs($otherUser)->put("/applications/{$application->id}", [
            'company_name' => 'Changed Co',
            'title' => 'Changed Title',
            'status' => 'offer',
        ])->assertForbidden();
        $this->actingAs($otherUser)->delete("/applications/{$application->id}")->assertForbidden();
    }

    public function test_status_update_persists_and_sets_response_timestamp(): void
    {
        $user = User::factory()->create();
        $application = JobApplication::factory()->for($user)->create([
            'status' => 'applied',
            'response_received_at' => null,
        ]);

        $this->actingAs($user)->patch("/applications/{$application->id}/status", [
            'status' => 'interviewing',
        ])->assertRedirect();

        $application->refresh();

        $this->assertSame('interviewing', $application->status);
        $this->assertNotNull($application->response_received_at);
        $this->assertDatabaseHas('application_notes', [
            'user_id' => $user->id,
            'job_application_id' => $application->id,
            'kind' => 'activity',
            'body' => 'Moved from Applied to Interviewing.',
        ]);
    }

    public function test_status_update_can_persist_kanban_order(): void
    {
        $user = User::factory()->create();
        $first = JobApplication::factory()->for($user)->create([
            'status' => 'applied',
            'sort_order' => 1,
        ]);
        $second = JobApplication::factory()->for($user)->create([
            'status' => 'applied',
            'sort_order' => 2,
        ]);
        $moving = JobApplication::factory()->for($user)->create([
            'status' => 'saved',
            'sort_order' => 1,
        ]);

        $this->actingAs($user)->patch("/applications/{$moving->id}/status", [
            'status' => 'applied',
            'ordered_ids' => [$second->id, $moving->id, $first->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('job_applications', [
            'id' => $second->id,
            'status' => 'applied',
            'sort_order' => 1,
        ]);
        $this->assertDatabaseHas('job_applications', [
            'id' => $moving->id,
            'status' => 'applied',
            'sort_order' => 2,
        ]);
        $this->assertDatabaseHas('job_applications', [
            'id' => $first->id,
            'status' => 'applied',
            'sort_order' => 3,
        ]);
    }

    public function test_task_completion_persists_for_the_owner(): void
    {
        $user = User::factory()->create();
        $task = ApplicationTask::factory()->for($user)->create([
            'completed_at' => null,
        ]);

        $this->actingAs($user)->patch("/tasks/{$task->id}/complete")->assertRedirect();

        $this->assertNotNull($task->fresh()->completed_at);
    }

    public function test_dashboard_metrics_are_scoped_to_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        JobApplication::factory()->for($user)->create(['status' => 'applied']);
        JobApplication::factory()->for($user)->create(['status' => 'interviewing', 'response_received_at' => now()]);
        JobApplication::factory()->for($user)->create(['status' => 'rejected', 'response_received_at' => now()]);
        JobApplication::factory()->for($otherUser)->create(['status' => 'interviewing', 'response_received_at' => now()]);

        Interview::factory()->for($user)->create(['scheduled_at' => now()->addDays(2)]);
        Interview::factory()->for($otherUser)->create(['scheduled_at' => now()->addDays(2)]);

        ApplicationTask::factory()->for($user)->create(['due_at' => now()->subDay(), 'completed_at' => null]);
        ApplicationTask::factory()->for($otherUser)->create(['due_at' => now()->subDay(), 'completed_at' => null]);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('metrics.activeApplications', 2)
                ->where('metrics.interviewsThisWeek', 1)
                ->where('metrics.overdueTasks', 1)
                ->where('metrics.responseRate', 67)
            );
    }

    public function test_attachment_download_is_private_to_the_owner(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $application = JobApplication::factory()->for($owner)->create();

        $file = UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf');

        $this->actingAs($owner)->post("/applications/{$application->id}/attachments", [
            'category' => 'resume',
            'file' => $file,
        ])->assertRedirect();

        $attachment = ApplicationAttachment::query()->firstOrFail();

        $this->actingAs($otherUser)
            ->get("/attachments/{$attachment->id}/download")
            ->assertForbidden();

        $this->actingAs($owner)
            ->get("/attachments/{$attachment->id}/download")
            ->assertOk();
    }

    public function test_database_seeder_creates_the_demo_account(): void
    {
        $this->seed();

        $demo = User::query()->where('email', 'demo@example.com')->firstOrFail();

        $this->assertDatabaseHas('users', [
            'email' => 'demo@example.com',
        ]);
        $this->assertSame(4, $demo->applications()->count());
        $this->assertGreaterThanOrEqual(2, $demo->interviews()->count());
        $this->assertGreaterThanOrEqual(3, $demo->tasks()->count());
        $this->assertGreaterThanOrEqual(1, $demo->contacts()->count());
        $this->assertGreaterThanOrEqual(2, $demo->applications()->withCount('attachments')->get()->sum('attachments_count'));
    }
}
