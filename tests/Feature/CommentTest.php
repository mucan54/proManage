<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Project;
use App\Models\Task;
use App\Models\Comment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $anotherUser;
    private Project $project;
    private Task $task;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        // Run the roles and permissions seeder
        $this->seed(\Database\Seeders\RolesPermissionsSeeder::class);

        $this->user = User::factory()->create(['role' => 'user']);
        $this->user->assignRole('user');
        
        $this->anotherUser = User::factory()->create(['role' => 'user']);
        $this->anotherUser->assignRole('user');
        
        $this->project = Project::factory()->create(['created_by' => $this->user->id]);
        $this->task = Task::factory()->create([
            'project_id' => $this->project->id,
            'assigned_to' => $this->user->id,
        ]);
        $this->token = $this->user->createToken('test-token')->plainTextToken;
    }

    public function test_authenticated_user_can_add_comment_to_task()
    {
        $commentData = [
            'content' => 'This is a test comment on the task.',
            'task_id' => $this->task->id,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/comments', $commentData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'content',
                    'task_id',
                    'user_id',
                    'created_at',
                    'updated_at',
                    'user',
                    'task',
                ]
            ]);

        $this->assertDatabaseHas('comments', [
            'content' => 'This is a test comment on the task.',
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);
    }

    public function test_unauthenticated_user_cannot_add_comment()
    {
        $commentData = [
            'content' => 'This is a test comment.',
            'task_id' => $this->task->id,
        ];

        $response = $this->postJson('/api/comments', $commentData);

        $response->assertStatus(401);
    }

    public function test_comment_creation_requires_content()
    {
        $commentData = [
            'task_id' => $this->task->id,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/comments', $commentData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['content']);
    }

    public function test_comment_creation_requires_valid_task_id()
    {
        $commentData = [
            'content' => 'This is a test comment.',
            'task_id' => 999999, // Non-existent task ID
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/comments', $commentData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['task_id']);
    }

    public function test_comment_creation_sets_user_correctly()
    {
        $commentData = [
            'content' => 'This is my comment.',
            'task_id' => $this->task->id,
        ];

        $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/comments', $commentData);

        $comment = Comment::where('content', 'This is my comment.')->first();
        $this->assertEquals($this->user->id, $comment->user_id);
    }

    public function test_user_can_update_own_comment()
    {
        $comment = Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'content' => 'Original comment content',
        ]);

        $updateData = [
            'content' => 'Updated comment content',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/comments/{$comment->id}", $updateData);

        $response->assertStatus(200);

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'content' => 'Updated comment content',
        ]);
    }

    public function test_user_cannot_update_another_users_comment()
    {
        $comment = Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->anotherUser->id,
            'content' => 'Another user comment',
        ]);

        $updateData = [
            'content' => 'Trying to update someone elses comment',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/comments/{$comment->id}", $updateData);

        $response->assertStatus(403);
    }

    public function test_user_can_delete_own_comment()
    {
        $comment = Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->deleteJson("/api/comments/{$comment->id}");

        $response->assertStatus(200);

        $this->assertDatabaseMissing('comments', [
            'id' => $comment->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_comment()
    {
        $comment = Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->anotherUser->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->deleteJson("/api/comments/{$comment->id}");

        $response->assertStatus(403);
    }

    public function test_user_can_view_comment_with_relations()
    {
        $comment = Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson("/api/comments/{$comment->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'content',
                    'task_id',
                    'user_id',
                    'user' => [
                        'id',
                        'name',
                    ],
                    'task' => [
                        'id',
                        'title',
                        'project' => [
                            'id',
                            'title', // Changed from 'name' to 'title'
                        ],
                    ],
                    'created_at',
                    'updated_at',
                ]
            ]);
    }

    public function test_comments_list_with_pagination()
    {
        Comment::factory()->count(15)->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/comments?per_page=10');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'total',
            ]);

        $responseData = $response->json();
        $this->assertCount(10, $responseData['data']);
        $this->assertEquals(15, $responseData['total']);
    }

    public function test_comments_can_be_filtered_by_task()
    {
        $anotherTask = Task::factory()->create(['project_id' => $this->project->id]);

        Comment::factory()->count(3)->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);

        Comment::factory()->count(2)->create([
            'task_id' => $anotherTask->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson("/api/comments?task_id={$this->task->id}");

        $response->assertStatus(200);

        $responseData = $response->json();
        $this->assertEquals(3, $responseData['total']);

        foreach ($responseData['data'] as $comment) {
            $this->assertEquals($this->task->id, $comment['task_id']);
        }
    }

    public function test_comments_can_be_filtered_by_user()
    {
        Comment::factory()->count(3)->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);

        Comment::factory()->count(2)->create([
            'task_id' => $this->task->id,
            'user_id' => $this->anotherUser->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson("/api/comments?user_id={$this->user->id}");

        $response->assertStatus(200);

        $responseData = $response->json();
        $this->assertEquals(3, $responseData['total']);

        foreach ($responseData['data'] as $comment) {
            $this->assertEquals($this->user->id, $comment['user_id']);
        }
    }

    public function test_comment_content_can_be_searched()
    {
        Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'content' => 'This is a searchable comment about bugs',
        ]);

        Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'content' => 'This is another comment about features',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/comments?search=bugs');

        $response->assertStatus(200);

        $responseData = $response->json();
        $this->assertEquals(1, $responseData['total']);
        $this->assertStringContainsString('bugs', $responseData['data'][0]['content']);
    }

    public function test_long_comment_content_is_accepted()
    {
        $longContent = str_repeat('This is a very long comment content. ', 100);

        $commentData = [
            'content' => $longContent,
            'task_id' => $this->task->id,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/comments', $commentData);

        $response->assertStatus(201);

        // Use assertDatabaseHas with a more flexible approach
        $this->assertDatabaseHas('comments', [
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);

        // Verify the content separately, accounting for potential whitespace trimming
        $comment = Comment::where([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ])->latest()->first();

        // Laravel's TrimStrings middleware might trim trailing whitespace
        $expectedContent = rtrim($longContent);
        $this->assertEquals($expectedContent, $comment->content);
    }

    public function test_empty_comment_content_is_rejected()
    {
        $commentData = [
            'content' => '',
            'task_id' => $this->task->id,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/comments', $commentData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['content']);
    }

    public function test_comment_timestamps_are_set_correctly()
    {
        $commentData = [
            'content' => 'Test comment for timestamps',
            'task_id' => $this->task->id,
        ];

        $beforeCreation = now()->subSeconds(1); // Give 1 second buffer

        $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/comments', $commentData);

        $afterCreation = now()->addSeconds(1); // Give 1 second buffer

        $comment = Comment::where('content', 'Test comment for timestamps')->first();

        $this->assertTrue($comment->created_at->between($beforeCreation, $afterCreation));
        $this->assertTrue($comment->updated_at->between($beforeCreation, $afterCreation));
    }

    public function test_user_can_get_task_comments()
    {
        $anotherTask = Task::factory()->create(['project_id' => $this->project->id]);

        Comment::factory()->count(3)->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);

        Comment::factory()->count(2)->create([
            'task_id' => $anotherTask->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson("/api/tasks/{$this->task->id}/comments");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'total',
            ]);

        $responseData = $response->json();
        $this->assertEquals(3, $responseData['total']);

        foreach ($responseData['data'] as $comment) {
            $this->assertEquals($this->task->id, $comment['task_id']);
        }
    }

    public function test_user_can_add_comment_to_specific_task()
    {
        $commentData = [
            'content' => 'This is a comment added to specific task',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson("/api/tasks/{$this->task->id}/comments", $commentData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'content',
                    'task_id',
                    'user_id',
                    'user',
                    'created_at',
                    'updated_at',
                ]
            ]);

        $this->assertDatabaseHas('comments', [
            'content' => 'This is a comment added to specific task',
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);
    }

    public function test_task_comments_supports_pagination()
    {
        Comment::factory()->count(15)->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson("/api/tasks/{$this->task->id}/comments?per_page=10");

        $response->assertStatus(200);

        $responseData = $response->json();
        $this->assertCount(10, $responseData['data']);
        $this->assertEquals(15, $responseData['total']);
    }

    public function test_add_comment_to_task_requires_content()
    {
        $commentData = [];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson("/api/tasks/{$this->task->id}/comments", $commentData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['content']);
    }

    public function test_add_comment_to_task_with_invalid_task_id()
    {
        $commentData = [
            'content' => 'Test comment',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson("/api/tasks/999999/comments", $commentData);

        $response->assertStatus(404);
    }
}
