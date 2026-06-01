<?php

namespace Database\Factories;

use App\Models\ApplicationNote;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApplicationNote>
 */
class ApplicationNoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'job_application_id' => JobApplication::factory(),
            'kind' => fake()->randomElement(['note', 'activity']),
            'body' => fake()->paragraph(),
        ];
    }
}
