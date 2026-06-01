<?php

namespace Database\Seeders;

use App\Models\ApplicationAttachment;
use App\Models\ApplicationNote;
use App\Models\ApplicationTask;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $demo = User::query()->updateOrCreate(
            ['email' => 'demo@example.com'],
            [
                'name' => 'Bipul Candidate',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $companies = collect([
            [
                'name' => 'Northstar Labs',
                'industry' => 'Developer Tools',
                'location' => 'Remote',
                'website' => 'https://northstarlabs.example',
            ],
            [
                'name' => 'BrightBank',
                'industry' => 'Fintech',
                'location' => 'New York, NY',
                'website' => 'https://brightbank.example',
            ],
            [
                'name' => 'CarePilot Health',
                'industry' => 'Healthcare',
                'location' => 'Boston, MA',
                'website' => 'https://carepilot.example',
            ],
            [
                'name' => 'Atlas Commerce',
                'industry' => 'Marketplace',
                'location' => 'Austin, TX',
                'website' => 'https://atlascommerce.example',
            ],
        ])->map(fn (array $company) => Company::query()->updateOrCreate(
            ['user_id' => $demo->id, 'name' => $company['name']],
            $company + ['description' => 'Seeded portfolio demo company.'],
        ));

        $applications = collect([
            [
                'company' => 'Northstar Labs',
                'title' => 'Senior Laravel Engineer',
                'status' => 'interviewing',
                'source' => 'Referral',
                'employment_type' => 'Full-time',
                'location' => 'Remote',
                'salary_range' => '$135k-$165k',
                'priority' => 'high',
                'applied_at' => now()->subDays(12),
                'response_received_at' => now()->subDays(8),
                'description' => 'Backend-heavy product role focused on workflow automation.',
            ],
            [
                'company' => 'BrightBank',
                'title' => 'Full Stack Product Engineer',
                'status' => 'applied',
                'source' => 'LinkedIn',
                'employment_type' => 'Full-time',
                'location' => 'New York, NY',
                'salary_range' => '$125k-$155k',
                'priority' => 'medium',
                'applied_at' => now()->subDays(5),
                'description' => 'Customer onboarding and internal operations tooling.',
            ],
            [
                'company' => 'CarePilot Health',
                'title' => 'Frontend Platform Engineer',
                'status' => 'screening',
                'source' => 'Company site',
                'employment_type' => 'Remote',
                'location' => 'Remote',
                'salary_range' => '$120k-$150k',
                'priority' => 'medium',
                'applied_at' => now()->subDays(18),
                'response_received_at' => now()->subDays(2),
                'description' => 'Vue/Inertia dashboard work for clinical operations.',
            ],
            [
                'company' => 'Atlas Commerce',
                'title' => 'Backend Engineer',
                'status' => 'rejected',
                'source' => 'Indeed',
                'employment_type' => 'Full-time',
                'location' => 'Austin, TX',
                'salary_range' => '$115k-$145k',
                'priority' => 'low',
                'applied_at' => now()->subDays(30),
                'response_received_at' => now()->subDays(21),
                'description' => 'Marketplace search and catalog infrastructure.',
            ],
        ])->map(function (array $application) use ($companies, $demo) {
            $company = $companies->firstWhere('name', $application['company']);
            unset($application['company']);

            return JobApplication::query()->updateOrCreate(
                [
                    'user_id' => $demo->id,
                    'company_id' => $company->id,
                    'title' => $application['title'],
                ],
                $application + ['user_id' => $demo->id, 'company_id' => $company->id],
            );
        });

        $northstar = $applications->firstWhere('title', 'Senior Laravel Engineer');
        $brightBank = $applications->firstWhere('title', 'Full Stack Product Engineer');
        $carePilot = $applications->firstWhere('title', 'Frontend Platform Engineer');

        Contact::query()->updateOrCreate(
            ['user_id' => $demo->id, 'email' => 'maya.reed@northstarlabs.example'],
            [
                'company_id' => $northstar->company_id,
                'job_application_id' => $northstar->id,
                'name' => 'Maya Reed',
                'title' => 'Senior Technical Recruiter',
                'notes' => 'Prefers concise follow-ups with links to shipped work.',
            ],
        );

        Interview::query()->updateOrCreate(
            ['user_id' => $demo->id, 'job_application_id' => $northstar->id, 'type' => 'technical'],
            [
                'scheduled_at' => now()->addDays(2)->setTime(14, 0),
                'location' => 'Zoom',
                'outcome' => 'pending',
                'notes' => 'Prepare Laravel authorization and queue examples.',
            ],
        );

        Interview::query()->updateOrCreate(
            ['user_id' => $demo->id, 'job_application_id' => $carePilot->id, 'type' => 'phone_screen'],
            [
                'scheduled_at' => now()->addDays(5)->setTime(10, 30),
                'location' => 'Google Meet',
                'outcome' => 'pending',
                'notes' => 'Ask about design system ownership and product cadence.',
            ],
        );

        foreach ([
            [$northstar, 'Send architecture notes after technical screen', 'high', now()->addDay()],
            [$brightBank, 'Follow up on application status', 'medium', now()->subDay()],
            [$carePilot, 'Tailor portfolio case study for healthcare workflows', 'medium', now()->addDays(3)],
        ] as [$application, $title, $priority, $dueAt]) {
            ApplicationTask::query()->updateOrCreate(
                ['user_id' => $demo->id, 'job_application_id' => $application->id, 'title' => $title],
                ['priority' => $priority, 'due_at' => $dueAt, 'completed_at' => null],
            );
        }

        foreach ($applications as $application) {
            ApplicationNote::query()->updateOrCreate(
                [
                    'user_id' => $demo->id,
                    'job_application_id' => $application->id,
                    'kind' => 'activity',
                ],
                [
                    'body' => "Seeded activity note for {$application->title}.",
                ],
            );
        }

        foreach ([
            [$northstar, 'resume', 'Bipul-Karmokar-Northstar-Resume.txt', 'Tailored resume highlighting Laravel policy, Inertia, and workflow automation experience.'],
            [$carePilot, 'cover_letter', 'CarePilot-Cover-Letter.txt', 'Cover letter focused on Vue dashboards, healthcare operations, and product-minded engineering.'],
        ] as [$application, $category, $name, $contents]) {
            $path = "application-attachments/{$application->id}/{$name}";

            Storage::disk('local')->put($path, $contents);

            ApplicationAttachment::query()->updateOrCreate(
                [
                    'user_id' => $demo->id,
                    'job_application_id' => $application->id,
                    'original_name' => $name,
                ],
                [
                    'category' => $category,
                    'disk' => 'local',
                    'path' => $path,
                    'mime_type' => 'text/plain',
                    'size' => strlen($contents),
                ],
            );
        }
    }
}
