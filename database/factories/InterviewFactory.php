<?php

namespace Database\Factories;

use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Interview>
 */
class InterviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'job_application_id' => JobApplication::factory(),
            'contact_id' => null,
            'type' => fake()->randomElement(['phone_screen', 'technical', 'onsite', 'final']),
            'scheduled_at' => fake()->dateTimeBetween('-10 days', '+21 days'),
            'location' => fake()->randomElement(['Zoom', 'Google Meet', 'Onsite', 'Phone']),
            'outcome' => fake()->optional()->randomElement(['pending', 'passed', 'failed']),
            'notes' => fake()->optional()->paragraph(),
        ];
    }
}
