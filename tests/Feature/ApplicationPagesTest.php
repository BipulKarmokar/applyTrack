<?php

namespace Tests\Feature;

use App\Models\ApplicationAttachment;
use App\Models\ApplicationNote;
use App\Models\ApplicationTask;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ApplicationPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_applications_index_is_searchable_filterable_and_scoped_to_the_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $northstar = Company::factory()->for($user)->create(['name' => 'Northstar Labs']);
        $orbit = Company::factory()->for($user)->create(['name' => 'Orbit Systems']);
        $otherCompany = Company::factory()->for($otherUser)->create(['name' => 'Private Company']);

        JobApplication::factory()->for($user)->for($northstar, 'company')->create([
            'title' => 'Product Engineer',
            'status' => 'applied',
            'source' => 'LinkedIn',
            'employment_type' => 'Full-time',
            'salary_range' => '$120k - $140k',
            'posting_url' => 'https://example.com/product-engineer',
            'description' => 'Own product-facing engineering work.',
            'applied_at' => now()->subDays(3),
        ]);
        JobApplication::factory()->for($user)->for($orbit, 'company')->create([
            'title' => 'Backend Engineer',
            'status' => 'interviewing',
            'source' => 'Referral',
            'applied_at' => now()->subDay(),
        ]);
        JobApplication::factory()->for($otherUser)->for($otherCompany, 'company')->create([
            'title' => 'Product Engineer',
            'status' => 'applied',
            'source' => 'LinkedIn',
        ]);

        $this->actingAs($user)
            ->get('/applications/table?search=Product&status=applied&source=LinkedIn&sort=applied_at&direction=desc')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Applications/Index')
                ->where('filters.search', 'Product')
                ->where('filters.status', 'applied')
                ->where('filters.source', 'LinkedIn')
                ->where('sort.field', 'applied_at')
                ->where('sort.direction', 'desc')
                ->has('statusOptions', 7)
                ->has('sourceOptions')
                ->has('applications.data', 1)
                ->where('applications.data.0.title', 'Product Engineer')
                ->where('applications.data.0.company.name', 'Northstar Labs')
                ->where('applications.data.0.employment_type', 'Full-time')
                ->where('applications.data.0.salary_range', '$120k - $140k')
                ->where('applications.data.0.posting_url', 'https://example.com/product-engineer')
                ->where('applications.data.0.description', 'Own product-facing engineering work.')
                ->where('applications.data.0.open_tasks_count', 0)
            );
    }

    public function test_create_page_receives_form_options(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/applications/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Applications/Create')
                ->has('statusOptions', 7)
                ->has('priorityOptions', 3)
                ->has('sourceOptions')
            );
    }

    public function test_create_page_can_preselect_a_kanban_status(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/applications/create?status=screening')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Applications/Create')
                ->where('application.status', 'screening')
            );
    }

    public function test_show_route_opens_application_detail_modal_on_the_kanban_page(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create(['name' => 'Northstar Labs']);
        $application = JobApplication::factory()->for($user)->for($company, 'company')->create([
            'title' => 'Laravel Engineer',
            'status' => 'interviewing',
        ]);

        Contact::factory()->for($user)->for($company)->for($application, 'application')->create(['name' => 'Avery Recruiter']);
        Interview::factory()->for($user)->for($application, 'application')->create(['type' => 'technical']);
        ApplicationTask::factory()->for($user)->for($application, 'application')->create(['title' => 'Send follow-up']);
        ApplicationNote::factory()->for($user)->for($application, 'application')->create(['body' => 'Strong first call.']);
        ApplicationAttachment::factory()->for($user)->for($application, 'application')->create([
            'original_name' => 'resume.pdf',
            'category' => 'resume',
            'size' => 4096,
        ]);

        $this->actingAs($user)
            ->get("/applications/{$application->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Applications/Kanban')
                ->has('columns', 7)
                ->where('initialModal.mode', 'show')
                ->where('initialModal.application.title', 'Laravel Engineer')
                ->where('initialModal.application.company.name', 'Northstar Labs')
                ->has('initialModal.application.contacts', 1)
                ->has('initialModal.application.interviews', 1)
                ->has('initialModal.application.tasks', 1)
                ->has('initialModal.application.notes', 1)
                ->has('initialModal.application.attachments', 1)
                ->has('initialModal.statusOptions', 7)
                ->has('initialModal.priorityOptions', 3)
            );
    }

    public function test_edit_route_redirects_to_the_application_detail_modal(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->for($user)->create(['name' => 'Northstar Labs']);
        $application = JobApplication::factory()->for($user)->for($company, 'company')->create([
            'title' => 'Frontend Engineer',
            'status' => 'screening',
        ]);

        $this->actingAs($user)
            ->get("/applications/{$application->id}/edit")
            ->assertRedirect("/applications/{$application->id}");
    }

    public function test_application_modal_payload_receives_the_full_application_workspace_data(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $company = Company::factory()->for($user)->create(['name' => 'Northstar Labs']);
        $application = JobApplication::factory()->for($user)->for($company, 'company')->create([
            'title' => 'Laravel Engineer',
            'status' => 'interviewing',
        ]);
        $otherApplication = JobApplication::factory()->for($otherUser)->create();

        Contact::factory()->for($user)->for($company)->for($application, 'application')->create(['name' => 'Avery Recruiter']);
        Interview::factory()->for($user)->for($application, 'application')->create(['type' => 'technical']);
        ApplicationTask::factory()->for($user)->for($application, 'application')->create(['title' => 'Send follow-up']);
        ApplicationNote::factory()->for($user)->for($application, 'application')->create(['body' => 'Strong first call.']);
        ApplicationAttachment::factory()->for($user)->for($application, 'application')->create([
            'original_name' => 'resume.pdf',
            'category' => 'resume',
            'size' => 4096,
        ]);

        $this->actingAs($user)
            ->getJson("/applications/{$application->id}/modal")
            ->assertOk()
            ->assertJsonPath('application.title', 'Laravel Engineer')
            ->assertJsonPath('application.company.name', 'Northstar Labs')
            ->assertJsonCount(1, 'application.contacts')
            ->assertJsonCount(1, 'application.interviews')
            ->assertJsonCount(1, 'application.tasks')
            ->assertJsonCount(1, 'application.notes')
            ->assertJsonCount(1, 'application.attachments')
            ->assertJsonPath('application.attachments.0.category', 'resume')
            ->assertJsonPath('application.attachments.0.size', 4096)
            ->assertJsonStructure(['application' => ['attachments' => [['uploaded_at']]]])
            ->assertJsonCount(7, 'statusOptions')
            ->assertJsonCount(3, 'priorityOptions')
            ->assertJsonStructure(['sourceOptions']);

        $this->actingAs($user)
            ->getJson("/applications/{$otherApplication->id}/modal")
            ->assertForbidden();
    }

    public function test_application_modal_update_uses_the_same_validation_and_ownership_rules(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $company = Company::factory()->for($user)->create(['name' => 'Northstar Labs']);
        $application = JobApplication::factory()->for($user)->for($company, 'company')->create([
            'title' => 'Laravel Engineer',
            'status' => 'applied',
        ]);
        $otherApplication = JobApplication::factory()->for($otherUser)->create();

        $payload = [
            'company_name' => 'Northstar Labs',
            'title' => 'Senior Laravel Engineer',
            'status' => 'interviewing',
            'source' => 'Referral',
            'employment_type' => 'Full-time',
            'location' => 'Remote',
            'salary_range' => '$130k - $150k',
            'posting_url' => 'https://example.com/senior-laravel-engineer',
            'priority' => 'high',
            'applied_at' => now()->toDateString(),
            'deadline_at' => now()->addWeek()->toDateString(),
            'description' => 'Updated from the modal edit flow.',
        ];

        $this->actingAs($user)
            ->put("/applications/{$application->id}/modal", $payload)
            ->assertRedirect("/applications/{$application->id}");

        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'title' => 'Senior Laravel Engineer',
            'status' => 'interviewing',
            'priority' => 'high',
        ]);

        $this->actingAs($user)
            ->put("/applications/{$application->id}/modal", [...$payload, 'title' => ''])
            ->assertSessionHasErrors('title');

        $this->actingAs($user)
            ->put("/applications/{$otherApplication->id}/modal", $payload)
            ->assertForbidden();
    }

    public function test_owner_can_delete_an_application_from_the_crud_flow(): void
    {
        $user = User::factory()->create();
        $application = JobApplication::factory()->for($user)->create();

        $this->actingAs($user)
            ->delete("/applications/{$application->id}")
            ->assertRedirect('/applications');

        $this->assertDatabaseMissing('job_applications', [
            'id' => $application->id,
        ]);
    }
}
