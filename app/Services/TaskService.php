<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Jobs\SendTaskAssignmentNotification;
use Illuminate\Support\Facades\Auth;

class TaskService extends AbstractService
{
    /**
     * Get the model class name
     */
    protected function getModelClass(): string
    {
        return Task::class;
    }

    /**
     * Get searchable columns for tasks
     */
    protected function getSearchableColumns(): array
    {
        return ['title', 'description'];
    }

    /**
     * Get all tasks with filtering and pagination
     *
     * @param array $filters
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function getAllTasks(array $filters = [])
    {
        try {
            // Disable user scope for tasks to allow proper filtering
            $query = Task::withoutUserScope();

            // Apply common filters (search, status)
            $query = $this->applyCommonFilters($query, $filters);

            // Apply status filter if provided
            if (!empty($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            // Apply priority filter if provided
            if (!empty($filters['priority'])) {
                $query->where('priority', $filters['priority']);
            }

            // Apply assigned_to filter if provided
            if (isset($filters['assigned_to'])) {
                $query->where('assigned_to', $filters['assigned_to']);
            }

            // Apply due_date filter if provided
            if (!empty($filters['due_date'])) {
                $query->whereDate('due_date', $filters['due_date']);
            }

            // Apply project filter if provided
            if (!empty($filters['project_id'])) {
                $query->where('project_id', $filters['project_id']);
            }

            // Apply user-specific filters based on role
            $user = $this->getUser();
            if ($user && $user instanceof \App\Models\User) {
                if ($user->role === 'user') {
                    // Regular users can only see tasks assigned to them
                    $query->where('assigned_to', $user->id);
                }
                // Managers and admins can see all tasks (no additional filtering needed)
            }

            return $query->with(['project', 'user'])->orderBy('created_at', 'desc')->paginate($filters['per_page'] ?? 15);
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['filters' => $filters]);
            throw $e;
        }
    }

    /**
     * Get tasks for a specific project
     *
     * @param int $projectId
     * @param array $filters
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function getProjectTasks(int $projectId, array $filters = [])
    {
        try {
            $query = $this->query()->where('project_id', $projectId);

            // Apply task-specific user filters
            $query = $this->applyTaskUserFilters($query);

            // Apply common filters
            $query = $this->applyCommonFilters($query, $filters);

            // Apply priority filter if provided
            if (!empty($filters['priority'])) {
                $query->where('priority', $filters['priority']);
            }

            return $query->with(['user'])->orderBy('created_at', 'desc')->paginate($filters['per_page'] ?? 15);
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['project_id' => $projectId, 'filters' => $filters]);
            throw $e;
        }
    }

    /**
     * Create a new task
     *
     * @param array $data
     * @return Task
     */
    public function createTask(array $data): Task
    {
        try {
            $data['status'] = $data['status'] ?? 'pending';
            $previousAssignedTo = null;

            $task = $this->create($data);

            // Send notification if task is assigned during creation
            if (isset($data['assigned_to']) && $data['assigned_to']) {
                $this->sendTaskAssignmentNotification($task, $data['assigned_to'], $previousAssignedTo);
            }

            return $task;
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['data' => $data]);
            throw $e;
        }
    }

    /**
     * Update an existing task
     *
     * @param Task $task
     * @param array $data
     * @return Task
     */
    public function updateTask(Task $task, array $data): Task
    {
        try {
            $previousAssignedTo = $task->assigned_to;
            $updatedTask = $this->update($task, $data);

            // Send notification if assignment changed
            if (isset($data['assigned_to']) && $data['assigned_to'] !== $previousAssignedTo) {
                $this->sendTaskAssignmentNotification($updatedTask, $data['assigned_to'], $previousAssignedTo);
            }

            return $updatedTask;
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['task_id' => $task->id, 'data' => $data]);
            throw $e;
        }
    }

    /**
     * Delete a task (soft delete to maintain consistency with model)
     *
     * @param Task $task
     * @return void
     */
    public function deleteTask(Task $task): void
    {
        try {
            // Use soft delete to maintain consistency with the model
            $task->delete();
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['task_id' => $task->id]);
            throw $e;
        }
    }

    /**
     * Assign a task to a user
     *
     * @param Task $task
     * @param int $userId
     * @return Task
     */
    public function assignTask(Task $task, int $userId): Task
    {
        try {
            $previousAssignedTo = $task->assigned_to;
            $updatedTask = $this->update($task, ['assigned_to' => $userId]);

            // Send notification for assignment
            $this->sendTaskAssignmentNotification($updatedTask, $userId, $previousAssignedTo);

            return $updatedTask;
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['task_id' => $task->id, 'user_id' => $userId]);
            throw $e;
        }
    }

    /**
     * Update task status
     *
     * @param Task $task
     * @param string $status
     * @return \Illuminate\Database\Eloquent\Model
     */
    public function updateTaskStatus(Task $task, string $status): \Illuminate\Database\Eloquent\Model
    {
        try {
            return $this->update($task, ['status' => $status]);
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, ['task_id' => $task->id, 'status' => $status]);
            throw $e;
        }
    }

    /**
     * Send task assignment notification
     *
     * @param Task $task
     * @param int $newAssigneeId
     * @param int|null $previousAssigneeId
     * @return void
     */
    protected function sendTaskAssignmentNotification(Task $task, int $newAssigneeId, ?int $previousAssigneeId = null): void
    {
        try {
            // Only send notification if this is a new assignment (not reassignment to same user)
            if ($newAssigneeId && $newAssigneeId !== $previousAssigneeId) {
                $assignedUser = User::find($newAssigneeId);

                if ($assignedUser && $assignedUser->email) {
                    // Load the task with its project relationship
                    $task->load('project');

                    // Dispatch the email notification job
                    SendTaskAssignmentNotification::dispatch($task, $assignedUser);
                }
            }
        } catch (\Exception $e) {
            $this->logError($e, __METHOD__, [
                'task_id' => $task->id,
                'new_assignee_id' => $newAssigneeId,
                'previous_assignee_id' => $previousAssigneeId
            ]);
            // Don't rethrow - notification failure shouldn't break task assignment
        }
    }
}
