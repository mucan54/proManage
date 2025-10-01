<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Queue;
use App\Jobs\SendTaskAssignmentNotification;
use Tests\TestCase;

class TaskServiceTest extends TestCase
{
    use RefreshDatabase;

    private TaskService $service;
    private User $user;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new TaskService();
        $this->user = User::factory()->create(['role' => 'user']);
        $this->project = Project::factory()->create(['created_by' => $this->user->id]);
    }

    public function test_get_all_tasks_returns_paginated_results()
    {
        Task::factory()->count(15)->create(['project_id' => $this->project->id]);

        $result = $this->service->getAllTasks(['per_page' => 10]);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertEquals(10, $result->perPage());
        $this->assertEquals(15, $result->total());
    }

    public function test_get_all_tasks_with_search()
    {
        Task::factory()->create([
            'title' => 'Searchable Task',
            'project_id' => $this->project->id
        ]);
        Task::factory()->create([
            'title' => 'Another Task',
            'project_id' => $this->project->id
        ]);

        $result = $this->service->getAllTasks(['search' => 'Searchable']);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('Searchable Task', $result->items()[0]->title);
    }

    public function test_create_task_successfully()
    {
        $this->actingAs($this->user);

        $taskData = [
            'title' => 'Test Task',
            'description' => 'Test Description',
            'project_id' => $this->project->id,
            'status' => 'pending',
            'priority' => 'medium',
        ];

        $result = $this->service->createTask($taskData);

        $this->assertInstanceOf(Task::class, $result);
        $this->assertEquals('Test Task', $result->title);
        $this->assertEquals($this->project->id, $result->project_id);
        $this->assertEquals('pending', $result->status);
    }

    public function test_update_task_successfully()
    {
        $task = Task::factory()->create(['project_id' => $this->project->id]);

        $updateData = [
            'title' => 'Updated Task',
            'description' => 'Updated Description',
            'status' => 'in_progress',
            'priority' => 'high',
        ];

        $result = $this->service->updateTask($task, $updateData);

        $this->assertEquals('Updated Task', $result->title);
        $this->assertEquals('Updated Description', $result->description);
        $this->assertEquals('in_progress', $result->status);
        $this->assertEquals('high', $result->priority);
    }

    public function test_delete_task_successfully()
    {
        $task = Task::factory()->create(['project_id' => $this->project->id]);

        $this->service->deleteTask($task);

        // Check that the task still exists in the database (soft delete)
        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
        
        // Verify it's soft deleted by checking the deleted_at column is not null
        $this->assertNotNull(Task::withTrashed()->find($task->id)->deleted_at);
    }

    public function test_get_all_tasks_filters_by_status()
    {
        Task::factory()->create(['status' => 'pending', 'project_id' => $this->project->id]);
        Task::factory()->create(['status' => 'completed', 'project_id' => $this->project->id]);

        $result = $this->service->getAllTasks(['status' => 'pending']);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('pending', $result->items()[0]->status);
    }

    public function test_get_all_tasks_filters_by_priority()
    {
        Task::factory()->create(['priority' => 'low', 'project_id' => $this->project->id]);
        Task::factory()->create(['priority' => 'urgent', 'project_id' => $this->project->id]);

        $result = $this->service->getAllTasks(['priority' => 'urgent']);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('urgent', $result->items()[0]->priority);
    }

    public function test_get_all_tasks_filters_by_project_id()
    {
        $anotherProject = Project::factory()->create(['created_by' => $this->user->id]);

        Task::factory()->create(['project_id' => $this->project->id]);
        Task::factory()->create(['project_id' => $anotherProject->id]);

        $result = $this->service->getAllTasks(['project_id' => $this->project->id]);

        $this->assertEquals(1, $result->total());
        $this->assertEquals($this->project->id, $result->items()[0]->project_id);
    }

    public function test_get_all_tasks_filters_by_assigned_to()
    {
        $assignedUser = User::factory()->create();

        Task::factory()->create(['project_id' => $this->project->id, 'assigned_to' => $assignedUser->id]);
        Task::factory()->create(['project_id' => $this->project->id, 'assigned_to' => null]);

        $result = $this->service->getAllTasks(['assigned_to' => $assignedUser->id]);

        $this->assertEquals(1, $result->total());
        $this->assertEquals($assignedUser->id, $result->items()[0]->assigned_to);
    }

    public function test_get_all_tasks_filters_by_due_date()
    {
        $dueDate = now()->addDays(5)->format('Y-m-d');

        Task::factory()->create(['project_id' => $this->project->id, 'due_date' => $dueDate]);
        Task::factory()->create(['project_id' => $this->project->id, 'due_date' => now()->addDays(10)]);

        $result = $this->service->getAllTasks(['due_date' => $dueDate]);

        $this->assertEquals(1, $result->total());
        $this->assertEquals($dueDate, $result->items()[0]->due_date->format('Y-m-d'));
    }

    public function test_get_all_tasks_sorts_by_created_at_desc()
    {
        $oldTask = Task::factory()->create([
            'project_id' => $this->project->id,
            'created_at' => now()->subDays(2)
        ]);
        $newTask = Task::factory()->create([
            'project_id' => $this->project->id,
            'created_at' => now()
        ]);

        $result = $this->service->getAllTasks([]);

        $this->assertEquals($newTask->id, $result->items()[0]->id);
        $this->assertEquals($oldTask->id, $result->items()[1]->id);
    }

    public function test_service_inherits_from_abstract_service()
    {
        $this->assertInstanceOf(\App\Services\AbstractService::class, $this->service);
    }

    public function test_get_model_class_returns_correct_class()
    {
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('getModelClass');
        $method->setAccessible(true);

        $result = $method->invoke($this->service);

        $this->assertEquals(Task::class, $result);
    }

    public function test_create_task_with_assignment()
    {
        $this->actingAs($this->user);
        $assignedUser = User::factory()->create();

        $taskData = [
            'title' => 'Assigned Task',
            'project_id' => $this->project->id,
            'assigned_to' => $assignedUser->id,
            'status' => 'pending',
        ];

        $result = $this->service->createTask($taskData);

        $this->assertEquals($assignedUser->id, $result->assigned_to);
    }

    public function test_update_task_changes_assignment()
    {
        $task = Task::factory()->create(['project_id' => $this->project->id]);
        $assignedUser = User::factory()->create();

        $updateData = ['assigned_to' => $assignedUser->id];

        $result = $this->service->updateTask($task, $updateData);

        $this->assertEquals($assignedUser->id, $result->assigned_to);
    }

    public function test_update_task_with_due_date()
    {
        $task = Task::factory()->create(['project_id' => $this->project->id]);
        $dueDate = now()->addDays(7)->format('Y-m-d');

        $updateData = ['due_date' => $dueDate];

        $result = $this->service->updateTask($task, $updateData);

        $this->assertEquals($dueDate, $result->due_date->format('Y-m-d'));
    }

    public function test_get_project_tasks_returns_paginated_results()
    {
        $anotherProject = Project::factory()->create(['created_by' => $this->user->id]);

        Task::factory()->count(5)->create(['project_id' => $this->project->id]);
        Task::factory()->count(3)->create(['project_id' => $anotherProject->id]);

        $result = $this->service->getProjectTasks($this->project->id, ['per_page' => 10]);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertEquals(5, $result->total());
        $this->assertEquals(10, $result->perPage());

        foreach ($result->items() as $task) {
            $this->assertEquals($this->project->id, $task->project_id);
        }
    }

    public function test_get_project_tasks_with_priority_filter()
    {
        Task::factory()->create(['project_id' => $this->project->id, 'priority' => 'low']);
        Task::factory()->create(['project_id' => $this->project->id, 'priority' => 'urgent']);

        $result = $this->service->getProjectTasks($this->project->id, ['priority' => 'urgent']);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('urgent', $result->items()[0]->priority);
    }

    public function test_assign_task_successfully()
    {
        $task = Task::factory()->create(['project_id' => $this->project->id, 'assigned_to' => null]);
        $assignedUser = User::factory()->create();

        $result = $this->service->assignTask($task, $assignedUser->id);

        $this->assertEquals($assignedUser->id, $result->assigned_to);
    }

    public function test_update_task_status_successfully()
    {
        $task = Task::factory()->create(['project_id' => $this->project->id, 'status' => 'pending']);

        $result = $this->service->updateTaskStatus($task, 'completed');

        $this->assertEquals('completed', $result->status);
    }

    public function test_create_task_sends_notification_when_assigned()
    {
        Queue::fake();
        $this->actingAs($this->user);
        $assignedUser = User::factory()->create(['email' => 'test@example.com']);

        $taskData = [
            'title' => 'Task with assignment',
            'project_id' => $this->project->id,
            'assigned_to' => $assignedUser->id,
            'status' => 'pending',
        ];

        $result = $this->service->createTask($taskData);

        Queue::assertPushed(SendTaskAssignmentNotification::class, function ($job) use ($result) {
            return $job->task->id === $result->id;
        });

        $this->assertEquals($assignedUser->id, $result->assigned_to);
    }

    public function test_update_task_sends_notification_when_assignment_changes()
    {
        Queue::fake();
        $assignedUser = User::factory()->create(['email' => 'test@example.com']);
        $newAssignedUser = User::factory()->create(['email' => 'new@example.com']);
        $task = Task::factory()->create([
            'project_id' => $this->project->id,
            'assigned_to' => $assignedUser->id
        ]);

        $result = $this->service->updateTask($task, ['assigned_to' => $newAssignedUser->id]);

        Queue::assertPushed(SendTaskAssignmentNotification::class, function ($job) use ($result) {
            return $job->task->id === $result->id;
        });

        $this->assertEquals($newAssignedUser->id, $result->assigned_to);
    }

    public function test_assign_task_sends_notification()
    {
        Queue::fake();
        $assignedUser = User::factory()->create(['email' => 'test@example.com']);
        $task = Task::factory()->create(['project_id' => $this->project->id, 'assigned_to' => null]);

        $result = $this->service->assignTask($task, $assignedUser->id);

        Queue::assertPushed(SendTaskAssignmentNotification::class, function ($job) use ($result) {
            return $job->task->id === $result->id;
        });

        $this->assertEquals($assignedUser->id, $result->assigned_to);
    }

    public function test_notification_not_sent_for_same_user_reassignment()
    {
        Queue::fake();
        $assignedUser = User::factory()->create(['email' => 'test@example.com']);
        $task = Task::factory()->create([
            'project_id' => $this->project->id,
            'assigned_to' => $assignedUser->id
        ]);

        $result = $this->service->updateTask($task, ['assigned_to' => $assignedUser->id]);

        Queue::assertNotPushed(SendTaskAssignmentNotification::class);

        $this->assertEquals($assignedUser->id, $result->assigned_to);
    }

    public function test_get_project_tasks_returns_empty_for_nonexistent_project()
    {
        $result = $this->service->getProjectTasks(999999, []);

        $this->assertEquals(0, $result->total());
        $this->assertEmpty($result->items());
    }

    public function test_get_project_tasks_with_search()
    {
        Task::factory()->create([
            'project_id' => $this->project->id,
            'title' => 'Searchable project task'
        ]);

        Task::factory()->create([
            'project_id' => $this->project->id,
            'title' => 'Another task'
        ]);

        $result = $this->service->getProjectTasks($this->project->id, ['search' => 'Searchable']);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('Searchable project task', $result->items()[0]->title);
    }

    public function test_get_project_tasks_with_status_filter()
    {
        Task::factory()->create(['project_id' => $this->project->id, 'status' => 'pending']);
        Task::factory()->create(['project_id' => $this->project->id, 'status' => 'completed']);

        $result = $this->service->getProjectTasks($this->project->id, ['status' => 'completed']);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('completed', $result->items()[0]->status);
    }

    public function test_get_project_tasks_sorts_by_created_at_desc()
    {
        $oldTask = Task::factory()->create([
            'project_id' => $this->project->id,
            'created_at' => now()->subDays(2)
        ]);

        $newTask = Task::factory()->create([
            'project_id' => $this->project->id,
            'created_at' => now()
        ]);

        $result = $this->service->getProjectTasks($this->project->id, []);

        $this->assertEquals($newTask->id, $result->items()[0]->id);
        $this->assertEquals($oldTask->id, $result->items()[1]->id);
    }

    public function test_task_service_handles_user_role_filtering()
    {
        $this->actingAs($this->user);

        // Create tasks assigned to different users
        $assignedUser = User::factory()->create();
        Task::factory()->create([
            'project_id' => $this->project->id,
            'assigned_to' => $this->user->id
        ]);

        Task::factory()->create([
            'project_id' => $this->project->id,
            'assigned_to' => $assignedUser->id
        ]);

        // Regular user should only see their own tasks
        $result = $this->service->getAllTasks([]);

        $this->assertEquals(1, $result->total());
        $this->assertEquals($this->user->id, $result->items()[0]->assigned_to);
    }
}
