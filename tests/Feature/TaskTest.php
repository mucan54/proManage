<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $assignedUser;
    private Project $project;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        // Run the roles and permissions seeder
        $this->seed(\Database\Seeders\RolesPermissionsSeeder::class);

        $this->user = User::factory()->create(['role' => 'manager']);
        $this->assignedUser = User::factory()->create(['role' => 'user']);
        $this->project = Project::factory()->create(['created_by' => $this->user->id]);
        $this->token = $this->user->createToken('test-token')->plainTextToken;

        // Assign Spatie roles
        $this->user->assignRole('manager');
        $this->assignedUser->assignRole('user');
    }

    public function test_authenticated_user_can_create_task()
    {
        $taskData = [
            'title' => 'Test Task',
            'description' => 'This is a test task description',
            'project_id' => $this->project->id,
            'assigned_to' => $this->assignedUser->id,
            'status' => 'pending',
            'priority' => 'medium',
            'due_date' => now()->addDays(7)->format('Y-m-d'),
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/tasks', $taskData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'description',
                    'project_id',
                    'status',
                    'priority',
                    'due_date',
                    'created_at',
                    'updated_at',
                ]
            ]);

        $this->assertDatabaseHas('tasks', [
            'title' => 'Test Task',
            'description' => 'This is a test task description',
            'project_id' => $this->project->id,
            'assigned_to' => $this->assignedUser->id,
            'status' => 'pending',
            'priority' => 'medium',
        ]);
    }

    public function test_authenticated_user_can_update_task()
    {
        $task = Task::factory()->create([
            'project_id' => $this->project->id,
            'title' => 'Original Title',
            'status' => 'pending',
            'priority' => 'low',
        ]);

        $updateData = [
            'title' => 'Updated Task Title',
            'description' => 'Updated task description',
            'status' => 'in_progress',
            'priority' => 'high',
            'due_date' => now()->addDays(5)->format('Y-m-d'),
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/tasks/{$task->id}", $updateData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'description',
                    'status',
                    'priority',
                    'due_date',
                    'project',
                    'user',
                ]
            ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated Task Title',
            'description' => 'Updated task description',
            'status' => 'in_progress',
            'priority' => 'high',
        ]);
    }

    public function test_task_update_with_assignment()
    {
        $task = Task::factory()->create([
            'project_id' => $this->project->id,
            'assigned_to' => null,
        ]);

        $updateData = [
            'title' => 'Updated Task',
            'assigned_to' => $this->assignedUser->id,
            'status' => 'in_progress',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/tasks/{$task->id}", $updateData);

        $response->assertStatus(200);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assigned_to' => $this->assignedUser->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_task_status_update_workflow()
    {
        $task = Task::factory()->create([
            'project_id' => $this->project->id,
            'status' => 'pending',
        ]);

        // Update to in_progress
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/tasks/{$task->id}", ['status' => 'in_progress']);

        $response->assertStatus(200);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'in_progress']);

        // Update to completed
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/tasks/{$task->id}", ['status' => 'completed']);

        $response->assertStatus(200);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'completed']);
    }

    public function test_task_priority_update()
    {
        $task = Task::factory()->create([
            'project_id' => $this->project->id,
            'priority' => 'low',
        ]);

        $updateData = ['priority' => 'urgent'];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/tasks/{$task->id}", $updateData);

        $response->assertStatus(200);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'priority' => 'urgent',
        ]);
    }

    public function test_task_due_date_update()
    {
        $task = Task::factory()->create([
            'project_id' => $this->project->id,
            'due_date' => now()->addDays(10),
        ]);

        $newDueDate = now()->addDays(3)->format('Y-m-d');
        $updateData = ['due_date' => $newDueDate];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/tasks/{$task->id}", $updateData);

        $response->assertStatus(200);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'due_date' => $newDueDate . ' 00:00:00',
        ]);
    }

    public function test_unauthenticated_user_cannot_update_task()
    {
        $task = Task::factory()->create(['project_id' => $this->project->id]);

        $updateData = ['title' => 'Updated Title'];

        $response = $this->putJson("/api/tasks/{$task->id}", $updateData);

        $response->assertStatus(401);
    }

    public function test_task_update_with_invalid_status()
    {
        $task = Task::factory()->create(['project_id' => $this->project->id]);

        $updateData = ['status' => 'invalid_status'];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/tasks/{$task->id}", $updateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_task_update_with_invalid_priority()
    {
        $task = Task::factory()->create(['project_id' => $this->project->id]);

        $updateData = ['priority' => 'invalid_priority'];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/tasks/{$task->id}", $updateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['priority']);
    }

    public function test_task_update_with_past_due_date()
    {
        $task = Task::factory()->create(['project_id' => $this->project->id]);

        $pastDate = now()->subDays(1)->format('Y-m-d');
        $updateData = ['due_date' => $pastDate];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/tasks/{$task->id}", $updateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['due_date']);
    }

    public function test_user_can_view_task_with_relations()
    {
        $task = Task::factory()->create([
            'project_id' => $this->project->id,
            'assigned_to' => $this->assignedUser->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson("/api/tasks/{$task->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'description',
                    'status',
                    'priority',
                    'project' => [
                        'id',
                        'title',
                    ],
                    'user' => [
                        'id',
                        'name',
                    ],
                    'comments',
                ]
            ]);
    }

    public function test_task_list_filtering_by_status()
    {
        Task::factory()->create(['project_id' => $this->project->id, 'status' => 'pending']);
        Task::factory()->create(['project_id' => $this->project->id, 'status' => 'in_progress']);
        Task::factory()->create(['project_id' => $this->project->id, 'status' => 'completed']);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/tasks?status=pending');

        $response->assertStatus(200);

        $responseData = $response->json();
        $this->assertEquals(1, $responseData['total']);
        $this->assertEquals('pending', $responseData['data'][0]['status']);
    }

    public function test_task_list_filtering_by_priority()
    {
        Task::factory()->create(['project_id' => $this->project->id, 'priority' => 'low']);
        Task::factory()->create(['project_id' => $this->project->id, 'priority' => 'high']);
        Task::factory()->create(['project_id' => $this->project->id, 'priority' => 'urgent']);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/tasks?priority=urgent');

        $response->assertStatus(200);

        $responseData = $response->json();
        $this->assertEquals(1, $responseData['total']);
        $this->assertEquals('urgent', $responseData['data'][0]['priority']);
    }

    public function test_project_tasks_endpoint()
    {
        $anotherProject = Project::factory()->create(['created_by' => $this->user->id]);

        Task::factory()->count(3)->create(['project_id' => $this->project->id]);
        Task::factory()->count(2)->create(['project_id' => $anotherProject->id]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson("/api/projects/{$this->project->id}/tasks");

        $response->assertStatus(200);

        $responseData = $response->json();
        $this->assertEquals(3, $responseData['total']);
    }

    public function test_user_can_delete_task()
    {
        $task = Task::factory()->create([
            'project_id' => $this->project->id,
            'assigned_to' => $this->user->id, // Assign to the test user to satisfy user scope
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->deleteJson("/api/tasks/{$task->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Task deleted successfully',
            ]);


        // Check that the task is soft deleted (exists but has deleted_at timestamp)
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
        ]);
        
        // Verify it's soft deleted by checking the deleted_at column is not null
        $this->assertNotNull(Task::withTrashed()->find($task->id)->deleted_at);
    }

    public function test_unauthenticated_user_cannot_delete_task()
    {
        $task = Task::factory()->create(['project_id' => $this->project->id]);

        $response = $this->deleteJson("/api/tasks/{$task->id}");

        $response->assertStatus(401);
    }

    public function test_user_cannot_delete_task_without_permission()
    {
        $anotherUser = User::factory()->create(['role' => 'user']);
        $anotherUser->assignRole('user');
        $anotherToken = $anotherUser->createToken('test-token')->plainTextToken;

        $task = Task::factory()->create([
            'project_id' => $this->project->id,
            'assigned_to' => $anotherUser->id, // Assign to the other user to satisfy user scope
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $anotherToken,
        ])->deleteJson("/api/tasks/{$task->id}");

        $response->assertStatus(403);
    }

    protected function tearDown(): void
    {
        // Reset the user scope to prevent test isolation issues
        Task::$userScope = false;
        
        parent::tearDown();
    }
}
