<?php
namespace App\Policies;

use App\Models\User;
use App\Models\Task;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        if(!$user->hasRole('admin')) {
            Task::$userScope = true;
        }

        return $user->hasRole(['manager', 'user']);
    }

    public function view(User $user, Task $task): bool
    {
        // Managers can view all tasks
        if ($user->hasRole('manager')) {
            return true;
        }

        // Users can only view tasks assigned to them
        if ($user->hasRole('user')) {
            return $user->id === $task->assigned_to;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('manager');
    }

    public function update(User $user, Task $task): bool
    {
        // Managers can update all tasks
        if ($user->hasRole('manager')) {
            return true;
        }

        // Users can only update tasks assigned to them
        if ($user->hasRole('user')) {
            return $user->id === $task->assigned_to;
        }

        return false;
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->hasRole('manager');
    }
}
