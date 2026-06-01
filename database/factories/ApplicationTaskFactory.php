<?php

namespace Database\Factories;

use App\Models\ApplicationTask;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApplicationTask>
 */
class ApplicationTaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'job_application_id' => JobApplication::factory(),
            'title' => fake()->randomElement(['Send follow-up email', 'Prepare portfolio stories', 'Upload tailored resume', 'Research team']),
            'priority' => fake()->randomElement(['low', 'medium', 'high']),
            'due_at' => fake()->dateTimeBetween('-5 days', '+14 days'),
            'completed_at' => fake()->optional(0.25)->dateTimeBetween('-7 days', 'now'),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
