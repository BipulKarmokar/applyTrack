<?php

namespace Database\Factories;

use App\Models\ApplicationAttachment;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApplicationAttachment>
 */
class ApplicationAttachmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'job_application_id' => JobApplication::factory(),
            'category' => fake()->randomElement(['resume', 'cover_letter', 'job_description', 'other']),
            'disk' => 'local',
            'path' => 'application-attachments/example.pdf',
            'original_name' => 'example.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ];
    }
}
