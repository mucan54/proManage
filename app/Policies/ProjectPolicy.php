<?php
namespace App\Policies;

use App\Models\User;
use App\Models\Project;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        // All authenticated users can view projects they have access to
        return true;
    }

    public function view(User $user, Project $project): bool
    {
        // Users can view projects they created or are assigned to
        if ($user->id === $project->created_by) {
            return true;
        }
        
        // Managers and admins can view any project
        return $user->hasRole(['manager', 'admin']);
    }

    public function create(User $user): bool
    {
        // All authenticated users can create projects
        return true;
    }

    public function update(User $user, Project $project): bool
    {
        // Users can update projects they created
        if ($user->id === $project->created_by) {
            return true;
        }
        
        // Managers and admins can update any project
        return $user->hasRole(['manager', 'admin']);
    }

    public function delete(User $user, Project $project): bool
    {
        // Users can delete projects they created
        if ($user->id === $project->created_by) {
            return true;
        }
        
        // Managers and admins can delete any project
        return $user->hasRole(['manager', 'admin']);
    }
}
