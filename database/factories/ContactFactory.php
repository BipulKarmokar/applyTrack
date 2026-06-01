<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Contact;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'company_id' => Company::factory(),
            'job_application_id' => JobApplication::factory(),
            'name' => fake()->name(),
            'title' => fake()->randomElement(['Recruiter', 'Hiring Manager', 'Engineering Manager']),
            'email' => fake()->safeEmail(),
            'phone' => fake()->optional()->phoneNumber(),
            'linkedin_url' => fake()->optional()->url(),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
