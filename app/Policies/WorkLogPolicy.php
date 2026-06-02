<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkLog;

class WorkLogPolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, WorkLog $workLog): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isManager()) {
            return $workLog->task->project->manager_id === $user->id;
        }

        if ($user->isEmployee()) {
            return $workLog->user_id === $user->id;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, int $taskId): bool
    {
        if ($user->isEmployee()) {
            // Must be assigned to the task
            $task = \App\Models\Task::find($taskId);
            return $task && $task->assignees()->where('users.id', $user->id)->exists();
        }

        return $user->isAdmin(); // Admins can do anything
    }

    /**
     * Determine whether the user can reply to the work log.
     */
    public function reply(User $user, WorkLog $workLog): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isManager()) {
            return $workLog->task->project->manager_id === $user->id;
        }

        return false;
    }
}
