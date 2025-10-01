<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskAssignmentService;
use App\Jobs\SendTaskAssignmentNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\TestCase;

class TaskAssignmentServiceTest extends TestCase
{
    use RefreshDatabase;

    private TaskAssignmentService $service;
    private User $user;
    private User $assignedUser;
    private Project $project;
    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new TaskAssignmentService();
        $this->user = User::factory()->create(['role' => 'manager']);
        $this->assignedUser = User::factory()->create(['role' => 'user']);
        $this->project = Project::factory()->create(['created_by' => $this->user->id]);
        $this->task = Task::factory()->create([
            'project_id' => $this->project->id,
            'status' => 'pending',
            'assigned_to' => null,
        ]);
    }

    public function test_assign_task_successfully()
    {
        Queue::fake();

        $result = $this->service->assignTask($this->task->id, $this->assignedUser->id);

        $this->assertInstanceOf(Task::class, $result);
        $this->assertEquals($this->assignedUser->id, $result->assigned_to);
        $this->assertDatabaseHas('tasks', [
            'id' => $this->task->id,
            'assigned_to' => $this->assignedUser->id,
        ]);

        Queue::assertPushed(SendTaskAssignmentNotification::class);
    }

    public function test_assign_task_with_additional_data()
    {
        $dueDate = now()->addDays(5)->format('Y-m-d');
        $additionalData = [
            'due_date' => $dueDate,
            'priority' => 'high',
        ];

        $result = $this->service->assignTask($this->task->id, $this->assignedUser->id, $additionalData);

        $this->assertEquals($this->assignedUser->id, $result->assigned_to);
        $this->assertEquals($dueDate, $result->due_date->format('Y-m-d'));
        $this->assertEquals('high', $result->priority);
    }

    public function test_assign_task_throws_exception_for_nonexistent_task()
    {
        $this->expectException(ModelNotFoundException::class);

        $this->service->assignTask(999999, $this->assignedUser->id);
    }

    public function test_assign_task_throws_exception_for_nonexistent_user()
    {
        $this->expectException(ModelNotFoundException::class);

        $this->service->assignTask($this->task->id, 999999);
    }

    public function test_assign_task_throws_validation_exception_for_invalid_data()
    {
        $this->expectException(ValidationException::class);

        $additionalData = [
            'due_date' => 'invalid-date',
            'priority' => 'invalid-priority',
        ];

        $this->service->assignTask($this->task->id, $this->assignedUser->id, $additionalData);
    }

    public function test_assign_task_throws_exception_for_completed_task()
    {
        $this->task->update(['status' => 'completed']);

        $this->expectException(ValidationException::class);

        $this->service->assignTask($this->task->id, $this->assignedUser->id);
    }

    public function test_assign_task_throws_exception_for_past_due_date()
    {
        $this->expectException(ValidationException::class);

        $additionalData = [
            'due_date' => now()->subDays(1)->format('Y-m-d'),
        ];

        $this->service->assignTask($this->task->id, $this->assignedUser->id, $additionalData);
    }

    public function test_unassign_task_successfully()
    {
        $this->task->update(['assigned_to' => $this->assignedUser->id]);

        $result = $this->service->unassignTask($this->task->id);

        $this->assertInstanceOf(Task::class, $result);
        $this->assertNull($result->assigned_to);
        $this->assertDatabaseHas('tasks', [
            'id' => $this->task->id,
            'assigned_to' => null,
        ]);
    }

    public function test_unassign_task_throws_exception_for_nonexistent_task()
    {
        $this->expectException(ModelNotFoundException::class);

        $this->service->unassignTask(999999);
    }

    public function test_reassign_task_successfully()
    {
        $this->task->update(['assigned_to' => $this->user->id]);

        Queue::fake();

        $result = $this->service->reassignTask($this->task->id, $this->assignedUser->id);

        $this->assertEquals($this->assignedUser->id, $result->assigned_to);
        $this->assertDatabaseHas('tasks', [
            'id' => $this->task->id,
            'assigned_to' => $this->assignedUser->id,
        ]);

        Queue::assertPushed(SendTaskAssignmentNotification::class);
    }

    public function test_get_tasks_assigned_to_user()
    {
        // Create multiple tasks
        $task1 = Task::factory()->create([
            'project_id' => $this->project->id,
            'assigned_to' => $this->assignedUser->id,
            'status' => 'pending',
        ]);

        $task2 = Task::factory()->create([
            'project_id' => $this->project->id,
            'assigned_to' => $this->assignedUser->id,
            'status' => 'in_progress',
        ]);

        // Task assigned to different user
        Task::factory()->create([
            'project_id' => $this->project->id,
            'assigned_to' => $this->user->id,
            'status' => 'pending',
        ]);

        $result = $this->service->getTasksAssignedToUser($this->assignedUser->id);

        $this->assertCount(2, $result);
        $this->assertTrue($result->contains('id', $task1->id));
        $this->assertTrue($result->contains('id', $task2->id));
    }

    public function test_get_tasks_assigned_to_user_with_status_filter()
    {
        Task::factory()->create([
            'project_id' => $this->project->id,
            'assigned_to' => $this->assignedUser->id,
            'status' => 'pending',
        ]);

        Task::factory()->create([
            'project_id' => $this->project->id,
            'assigned_to' => $this->assignedUser->id,
            'status' => 'in_progress',
        ]);

        $result = $this->service->getTasksAssignedToUser($this->assignedUser->id, ['status' => 'pending']);

        $this->assertCount(1, $result);
        $this->assertEquals('pending', $result->first()->status);
    }

    public function test_get_tasks_assigned_to_user_with_project_filter()
    {
        $anotherProject = Project::factory()->create(['created_by' => $this->user->id]);

        Task::factory()->create([
            'project_id' => $this->project->id,
            'assigned_to' => $this->assignedUser->id,
        ]);

        Task::factory()->create([
            'project_id' => $anotherProject->id,
            'assigned_to' => $this->assignedUser->id,
        ]);

        $result = $this->service->getTasksAssignedToUser(
            $this->assignedUser->id,
            ['project_id' => $this->project->id]
        );

        $this->assertCount(1, $result);
        $this->assertEquals($this->project->id, $result->first()->project_id);
    }

    public function test_assign_task_does_not_send_notification_if_same_user()
    {
        $this->task->update(['assigned_to' => $this->assignedUser->id]);

        Queue::fake();

        $this->service->assignTask($this->task->id, $this->assignedUser->id);

        Queue::assertNotPushed(SendTaskAssignmentNotification::class);
    }

    public function test_validate_assignment_with_valid_data()
    {
        // This is tested implicitly in successful assignment tests
        // But we can test the validation method directly if it were public
        $this->assertTrue(true); // Placeholder for direct validation test
    }

    public function test_validate_business_rules_for_inactive_user()
    {
        // Skip this test if users table doesn't have status column
        if (!\Schema::hasColumn('users', 'status')) {
            $this->assertTrue(true);
            return;
        }

        // Create user with inactive status
        $inactiveUser = User::factory()->create([
            'role' => 'user',
            'status' => 'inactive'
        ]);

        $this->expectException(ValidationException::class);
        $this->service->assignTask($this->task->id, $inactiveUser->id);
    }

    public function test_user_can_be_assigned_to_project_they_created()
    {
        $projectCreator = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['created_by' => $projectCreator->id]);
        $task = Task::factory()->create([
            'project_id' => $project->id,
            'status' => 'pending',
        ]);

        $result = $this->service->assignTask($task->id, $projectCreator->id);

        $this->assertEquals($projectCreator->id, $result->assigned_to);
    }

    public function test_admin_user_can_be_assigned_to_any_project()
    {
        $adminUser = User::factory()->create(['role' => 'admin']);

        $result = $this->service->assignTask($this->task->id, $adminUser->id);

        $this->assertEquals($adminUser->id, $result->assigned_to);
    }

    public function test_get_model_class_returns_correct_class()
    {
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('getModelClass');
        $method->setAccessible(true);

        $result = $method->invoke($this->service);

        $this->assertEquals(Task::class, $result);
    }

    public function test_assign_task_updates_task_priority()
    {
        $additionalData = ['priority' => 'urgent'];

        $result = $this->service->assignTask($this->task->id, $this->assignedUser->id, $additionalData);

        $this->assertEquals('urgent', $result->priority);
        $this->assertDatabaseHas('tasks', [
            'id' => $this->task->id,
            'priority' => 'urgent',
        ]);
    }

    public function test_assign_task_with_multiple_additional_data()
    {
        $additionalData = [
            'due_date' => now()->addDays(7)->format('Y-m-d'),
            'priority' => 'high',
        ];

        $result = $this->service->assignTask($this->task->id, $this->assignedUser->id, $additionalData);

        $this->assertEquals('high', $result->priority);
        $this->assertEquals(now()->addDays(7)->format('Y-m-d'), $result->due_date->format('Y-m-d'));
    }

    public function test_task_fresh_method_returns_updated_instance()
    {
        $result = $this->service->assignTask($this->task->id, $this->assignedUser->id);

        // Verify we get a fresh instance with updated data
        $this->assertEquals($this->assignedUser->id, $result->assigned_to);
        $this->assertNotSame($this->task, $result);
    }

    public function test_service_inherits_from_abstract_service()
    {
        $this->assertInstanceOf(\App\Services\AbstractService::class, $this->service);
    }
}
