<?php

namespace Tests\Feature;

use App\Models\ApplicationNote;
use App\Models\ApplicationTask;
use App\Models\Company;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardAndKanbanTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_receives_metrics_status_breakdown_and_action_lists(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $company = Company::factory()->for($user)->create(['name' => 'Northstar Labs']);

        $applied = JobApplication::factory()->for($user)->for($company, 'company')->create([
            'title' => 'Product Engineer',
            'status' => 'applied',
            'response_received_at' => null,
        ]);
        $interviewing = JobApplication::factory()->for($user)->for($company, 'company')->create([
            'title' => 'Laravel Engineer',
            'status' => 'interviewing',
            'response_received_at' => now(),
        ]);
        JobApplication::factory()->for($user)->for($company, 'company')->create([
            'status' => 'rejected',
            'response_received_at' => now(),
        ]);
        JobApplication::factory()->for($otherUser)->create([
            'status' => 'offer',
            'response_received_at' => now(),
        ]);

        Interview::factory()->for($user)->for($interviewing, 'application')->create([
            'scheduled_at' => now()->addDays(2),
            'type' => 'technical',
        ]);
        Interview::factory()->for($otherUser)->create(['scheduled_at' => now()->addDays(2)]);

        ApplicationTask::factory()->for($user)->for($applied, 'application')->create([
            'title' => 'Send portfolio link',
            'due_at' => now()->subDay(),
            'completed_at' => null,
        ]);
        ApplicationTask::factory()->for($otherUser)->create([
            'due_at' => now()->subDay(),
            'completed_at' => null,
        ]);

        ApplicationNote::factory()->for($user)->for($applied, 'application')->create([
            'kind' => 'activity',
            'body' => 'Applied through LinkedIn.',
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('metrics.activeApplications', 2)
                ->where('metrics.interviewsThisWeek', 1)
                ->where('metrics.overdueTasks', 1)
                ->where('metrics.responseRate', 67)
                ->where('statusBreakdown.1.status', 'applied')
                ->where('statusBreakdown.1.count', 1)
                ->has('upcomingInterviews', 1)
                ->where('upcomingInterviews.0.application.title', 'Laravel Engineer')
                ->has('overdueTasks', 1)
                ->where('overdueTasks.0.title', 'Send portfolio link')
                ->has('recentActivity')
            );
    }

    public function test_kanban_board_groups_applications_by_status_for_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $company = Company::factory()->for($user)->create(['name' => 'Northstar Labs']);

        JobApplication::factory()->for($user)->for($company, 'company')->create([
            'title' => 'Frontend Engineer',
            'status' => 'applied',
            'priority' => 'high',
            'sort_order' => 2,
        ]);
        JobApplication::factory()->for($user)->for($company, 'company')->create([
            'title' => 'Product Engineer',
            'status' => 'applied',
            'sort_order' => 1,
        ]);
        JobApplication::factory()->for($user)->for($company, 'company')->create([
            'title' => 'Staff Engineer',
            'status' => 'offer',
            'sort_order' => 1,
        ]);
        JobApplication::factory()->for($otherUser)->create([
            'title' => 'Private Role',
            'status' => 'applied',
        ]);

        $this->actingAs($user)
            ->get('/applications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Applications/Kanban')
                ->has('columns', 7)
                ->where('columns.1.status', 'applied')
                ->where('columns.1.count', 2)
                ->where('columns.1.applications.0.title', 'Product Engineer')
                ->where('columns.1.applications.1.title', 'Frontend Engineer')
                ->where('columns.4.status', 'offer')
                ->where('columns.4.count', 1)
                ->has('statusOptions', 7)
            );
    }
}
