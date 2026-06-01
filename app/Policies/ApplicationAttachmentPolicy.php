<?php

namespace App\Policies;

use App\Models\ApplicationAttachment;
use App\Models\User;

class ApplicationAttachmentPolicy
{
    public function view(User $user, ApplicationAttachment $attachment): bool
    {
        return $attachment->user_id === $user->id;
    }

    public function update(User $user, ApplicationAttachment $attachment): bool
    {
        return $attachment->user_id === $user->id;
    }

    public function delete(User $user, ApplicationAttachment $attachment): bool
    {
        return $attachment->user_id === $user->id;
    }
}
