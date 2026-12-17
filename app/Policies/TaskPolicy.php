<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    // Owner or assignee can see the task
    public function view(User $user, Task $task): bool
    {
        return $this->isOwner($user, $task) || $task->assigned_to === $user->id;
    }

    // Only the project owner can add tasks to the project
    public function create(User $user, Project $project): bool
    {
        return $user->id === $project->user_id;
    }

    public function update(User $user, Task $task): bool
    {
        return $this->isOwner($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $this->isOwner($user, $task);
    }

    // Owner or assignee can change ONLY the status
    public function updateStatus(User $user, Task $task): bool
    {
        return $this->isOwner($user, $task) || $task->assigned_to === $user->id;
    }

    private function isOwner(User $user, Task $task): bool
    {
        return $task->project->user_id === $user->id;
    }
}