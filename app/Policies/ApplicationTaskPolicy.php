<?php

namespace App\Policies;

use App\Models\ApplicationTask;
use App\Models\User;

class ApplicationTaskPolicy
{
    public function update(User $user, ApplicationTask $task): bool
    {
        return $task->user_id === $user->id;
    }

    public function delete(User $user, ApplicationTask $task): bool
    {
        return $task->user_id === $user->id;
    }
}
