<?php

namespace Tests\Feature;

use App\Models\ApplicationAttachment;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicationAttachmentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_attachment_upload_validates_category_and_file(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $application = JobApplication::factory()->for($user)->create();

        $this->actingAs($user)
            ->post("/applications/{$application->id}/attachments", [
                'category' => 'random_file',
                'file' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('category');

        $this->actingAs($user)
            ->post("/applications/{$application->id}/attachments", [
                'category' => 'resume',
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_owner_can_delete_an_attachment_and_its_private_file(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $application = JobApplication::factory()->for($user)->create();
        $file = UploadedFile::fake()->create('cover-letter.pdf', 100, 'application/pdf');

        $this->actingAs($user)
            ->post("/applications/{$application->id}/attachments", [
                'category' => 'cover_letter',
                'file' => $file,
            ])
            ->assertRedirect();

        $attachment = ApplicationAttachment::query()->firstOrFail();

        Storage::disk('local')->assertExists($attachment->path);

        $this->actingAs($user)
            ->delete("/attachments/{$attachment->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('application_attachments', [
            'id' => $attachment->id,
        ]);
        Storage::disk('local')->assertMissing($attachment->path);
    }

    public function test_attachment_delete_is_private_to_the_owner(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $attachment = ApplicationAttachment::factory()->for($owner)->create([
            'disk' => 'local',
            'path' => 'application-attachments/private/resume.pdf',
        ]);

        Storage::disk('local')->put($attachment->path, 'private resume');

        $this->actingAs($otherUser)
            ->delete("/attachments/{$attachment->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('application_attachments', [
            'id' => $attachment->id,
        ]);
        Storage::disk('local')->assertExists($attachment->path);
    }

    public function test_owner_can_update_attachment_category(): void
    {
        $user = User::factory()->create();
        $attachment = ApplicationAttachment::factory()->for($user)->create([
            'category' => 'resume',
        ]);

        $this->actingAs($user)
            ->patch("/attachments/{$attachment->id}", [
                'category' => 'job_description',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('application_attachments', [
            'id' => $attachment->id,
            'category' => 'job_description',
        ]);
    }

    public function test_attachment_category_update_is_private_to_the_owner(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $attachment = ApplicationAttachment::factory()->for($owner)->create([
            'category' => 'resume',
        ]);

        $this->actingAs($otherUser)
            ->patch("/attachments/{$attachment->id}", [
                'category' => 'cover_letter',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('application_attachments', [
            'id' => $attachment->id,
            'category' => 'resume',
        ]);
    }
}
