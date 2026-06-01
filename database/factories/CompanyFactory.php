<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->unique()->company(),
            'website' => fake()->url(),
            'industry' => fake()->randomElement(['SaaS', 'Fintech', 'Healthcare', 'Developer Tools', 'Marketplace']),
            'location' => fake()->city(),
            'description' => fake()->sentence(),
        ];
    }
}
