<?php

namespace App\Models;

use App\Models\User;
use App\Models\Task;

class TaskPolicy
{
    /**
     * Determine if the user can update (claim) the task.
     */
    public function update(User $user, Task $task): bool
    {
        return $user->family_id === $task->family_id;
    }
}