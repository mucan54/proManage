<?php

namespace App\Services;

use App\Models\Comment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CommentService extends AbstractService
{
    /**
     * Get the model class name
     */
    protected function getModelClass(): string
    {
        return Comment::class;
    }

    /**
     * Get searchable columns for comments
     */
    protected function getSearchableColumns(): array
    {
        return ['content'];
    }

    /**
     * Get all comments with filtering and pagination
     *
     * @param array $filters
     * @return \Illuminate\Pagination\LengthAwarePaginator
     * @throws \Exception
     */
    public function getAllComments(array $filters = [])
    {
        try {
            // Debug logging
            \Log::info('CommentService::getAllComments called', [
                'filters' => $filters,
                'user' => $this->getUser() ? $this->getUser()->id : 'null',
                'user_role' => $this->getUser() ? $this->getUser()->role : 'null'
            ]);

            // Disable user scope for comments to allow proper filtering
            $query = Comment::withoutUserScope();

            // Apply common filters (search, status)
            $query = $this->applyCommonFilters($query, $filters);

            // Apply task filter if provided
            if (!empty($filters['task_id'])) {
                $query->where('task_id', $filters['task_id']);
            }

            // Apply user filter if provided
            if (!empty($filters['user_id'])) {
                $query->where('user_id', $filters['user_id']);
            }

            // Apply user-specific filters based on role and authentication
            $user = $this->getUser();
            if ($user && $user instanceof \App\Models\User) {
                // For regular users, only show their own comments unless they're filtering by another user
                if ($user->role === 'user' && empty($filters['user_id'])) {
                    $query->where('user_id', $user->id);
                }
                // For managers and admins, they can see all comments (no additional filtering needed)
            }

            $perPage = $filters['per_page'] ?? 15;
            $page = $filters['page'] ?? 1;
            \Log::info('CommentService::getAllComments pagination', [
                'per_page' => $perPage,
                'page' => $page,
                'filters_per_page' => $filters['per_page'] ?? 'not set',
                'filters_page' => $filters['page'] ?? 'not set'
            ]);

            return $query->with(['user', 'task'])->orderBy('created_at', 'desc')->paginate($perPage, ['*'], 'page', $page);
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['filters' => $filters]);
            throw $e;
        }
    }

    /**
     * Get comments for a specific task
     *
     * @param int $taskId
     * @param array $filters
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function getTaskComments(int $taskId, array $filters = [])
    {
        try {
            $query = $this->query()->where('task_id', $taskId);

            // Apply common filters
            $query = $this->applyCommonFilters($query, $filters);

            $perPage = $filters['per_page'] ?? 15;
            $page = $filters['page'] ?? 1;

            return $query->with(['user'])->orderBy('created_at', 'desc')->paginate($perPage, ['*'], 'page', $page);
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['task_id' => $taskId, 'filters' => $filters]);
            throw $e;
        }
    }

    /**
     * Create a new comment
     *
     * @param array $data
     * @return Comment
     */
    public function createComment(array $data): Comment
    {
        try {
            $user = $this->getUser();
            $data['user_id'] = $user?->id ?? Auth::id();
            $data['status'] = $data['status'] ?? 'active';

            return $this->create($data);
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['data' => $data]);
            throw $e;
        }
    }

    /**
     * Update an existing comment
     *
     * @param Comment $comment
     * @param array $data
     * @return Model
     */
    public function updateComment(Comment $comment, array $data): Model
    {
        try {
            return $this->update($comment, $data);
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['comment_id' => $comment->id, 'data' => $data]);
            throw $e;
        }
    }

    /**
     * Delete a comment (force delete to match test expectations)
     *
     * @param Comment $comment
     * @return void
     */
    public function deleteComment(Comment $comment): void
    {
        try {
            // Force delete to completely remove from database
            $comment->forceDelete();
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['comment_id' => $comment->id]);
            throw $e;
        }
    }
}
