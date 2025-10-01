<?php
namespace App\Policies;

use App\Models\User;
use App\Models\Comment;

class CommentPolicy
{
    public function viewAny(User $user): bool
    {
        // All authenticated users can view comments they have access to
        return true;
    }

    public function view(User $user, Comment $comment): bool
    {
        // Users can view their own comments
        if ($user->hasRole('user') && $user->id === $comment->user_id) {
            return true;
        }
        
        // Users can view comments on tasks they are assigned to
        if ($user->hasRole('user') && $comment->task && $comment->task->assigned_to === $user->id) {
            return true;
        }
        
        // Users can view comments on projects they created
        if ($user->hasRole('user') && $comment->task && $comment->task->project && $comment->task->project->created_by === $user->id) {
            return true;
        }

        // Managers and admins can view any comment
        return $user->hasRole(['manager', 'admin']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['user', 'manager', 'admin']);
    }

    public function update(User $user, Comment $comment): bool
    {
        // Users can update their own comments
        if ($user->hasRole('user') && $user->id === $comment->user_id) {
            return true;
        }
        
        // Managers and admins can update any comment
        return $user->hasRole(['manager', 'admin']);
    }

    public function delete(User $user, Comment $comment): bool
    {
        // Users can delete their own comments
        if ($user->hasRole('user') && $user->id === $comment->user_id) {
            return true;
        }
        
        // Managers and admins can delete any comment
        return $user->hasRole(['manager', 'admin']);
    }
}
