<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobApplication>
 */
class JobApplicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'company_id' => Company::factory(),
            'title' => fake()->randomElement(['Product Engineer', 'Frontend Developer', 'Laravel Engineer', 'Full Stack Developer']),
            'status' => fake()->randomElement(JobApplication::STATUSES),
            'source' => fake()->randomElement(['LinkedIn', 'Company site', 'Referral', 'Indeed']),
            'employment_type' => fake()->randomElement(['Full-time', 'Contract', 'Remote']),
            'location' => fake()->randomElement(['Remote', 'New York, NY', 'San Francisco, CA', 'Austin, TX']),
            'salary_range' => fake()->randomElement(['$110k-$140k', '$130k-$165k', '$95k-$120k']),
            'posting_url' => fake()->url(),
            'priority' => fake()->randomElement(['low', 'medium', 'high']),
            'applied_at' => fake()->optional()->dateTimeBetween('-45 days', 'now'),
            'deadline_at' => fake()->optional()->dateTimeBetween('now', '+30 days'),
            'response_received_at' => null,
            'description' => fake()->paragraph(),
        ];
    }
}
