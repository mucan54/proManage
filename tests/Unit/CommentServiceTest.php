<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\Project;
use App\Models\Task;
use App\Models\Comment;
use App\Services\CommentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class CommentServiceTest extends TestCase
{
    use RefreshDatabase;

    private CommentService $service;
    private User $user;
    private Project $project;
    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new CommentService();
        $this->user = User::factory()->create(['role' => 'user']);
        $this->project = Project::factory()->create(['created_by' => $this->user->id]);
        $this->task = Task::factory()->create(['project_id' => $this->project->id]);
    }

    public function test_get_all_comments_returns_paginated_results()
    {
        Comment::factory()->count(15)->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id
        ]);

        $result = $this->service->getAllComments(['per_page' => 10]);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertEquals(10, $result->perPage());
        $this->assertEquals(15, $result->total());
    }

    public function test_get_all_comments_with_search()
    {
        Comment::factory()->create([
            'content' => 'Searchable comment content',
            'task_id' => $this->task->id,
            'user_id' => $this->user->id
        ]);
        Comment::factory()->create([
            'content' => 'Another comment',
            'task_id' => $this->task->id,
            'user_id' => $this->user->id
        ]);

        $result = $this->service->getAllComments(['search' => 'Searchable']);

        $this->assertEquals(1, $result->total());
        $this->assertStringContainsString('Searchable', $result->items()[0]->content);
    }

    public function test_create_comment_successfully()
    {
        $this->actingAs($this->user);

        $commentData = [
            'content' => 'Test comment content',
            'task_id' => $this->task->id,
        ];

        $result = $this->service->createComment($commentData);

        $this->assertInstanceOf(Comment::class, $result);
        $this->assertEquals('Test comment content', $result->content);
        $this->assertEquals($this->task->id, $result->task_id);
        $this->assertEquals($this->user->id, $result->user_id);
    }

    public function test_update_comment_successfully()
    {
        $comment = Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'content' => 'Original content'
        ]);

        $updateData = [
            'content' => 'Updated comment content',
        ];

        $result = $this->service->updateComment($comment, $updateData);

        $this->assertEquals('Updated comment content', $result->content);
        $this->assertEquals($this->task->id, $result->task_id);
        $this->assertEquals($this->user->id, $result->user_id);
    }

    public function test_delete_comment_successfully()
    {
        $comment = Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id
        ]);

        $this->service->deleteComment($comment);

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    public function test_get_all_comments_filters_by_task_id()
    {
        $anotherTask = Task::factory()->create(['project_id' => $this->project->id]);

        Comment::factory()->create(['task_id' => $this->task->id, 'user_id' => $this->user->id]);
        Comment::factory()->create(['task_id' => $anotherTask->id, 'user_id' => $this->user->id]);

        $result = $this->service->getAllComments(['task_id' => $this->task->id]);

        $this->assertEquals(1, $result->total());
        $this->assertEquals($this->task->id, $result->items()[0]->task_id);
    }

    public function test_get_all_comments_filters_by_user_id()
    {
        $anotherUser = User::factory()->create();

        Comment::factory()->create(['task_id' => $this->task->id, 'user_id' => $this->user->id]);
        Comment::factory()->create(['task_id' => $this->task->id, 'user_id' => $anotherUser->id]);

        $result = $this->service->getAllComments(['user_id' => $this->user->id]);

        $this->assertEquals(1, $result->total());
        $this->assertEquals($this->user->id, $result->items()[0]->user_id);
    }

    public function test_get_all_comments_sorts_by_created_at_desc()
    {
        $oldComment = Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'created_at' => now()->subDays(2)
        ]);
        $newComment = Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'created_at' => now()
        ]);

        $result = $this->service->getAllComments([]);

        $this->assertEquals($newComment->id, $result->items()[0]->id);
        $this->assertEquals($oldComment->id, $result->items()[1]->id);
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

        $this->assertEquals(Comment::class, $result);
    }

    public function test_create_comment_sets_user_from_auth()
    {
        $this->actingAs($this->user);

        $commentData = [
            'content' => 'User authenticated comment',
            'task_id' => $this->task->id,
        ];

        $result = $this->service->createComment($commentData);

        $this->assertEquals($this->user->id, $result->user_id);
    }

    public function test_get_all_comments_with_pagination_parameters()
    {
        Comment::factory()->count(25)->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id
        ]);

        $result = $this->service->getAllComments(['per_page' => 5, 'page' => 2]);

        $this->assertEquals(5, $result->perPage());
        $this->assertEquals(2, $result->currentPage());
        $this->assertEquals(25, $result->total());
    }

    public function test_update_comment_preserves_task_and_user()
    {
        $comment = Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'content' => 'Original content'
        ]);

        $updateData = ['content' => 'Updated content only'];

        $result = $this->service->updateComment($comment, $updateData);

        $this->assertEquals('Updated content only', $result->content);
        $this->assertEquals($this->task->id, $result->task_id);
        $this->assertEquals($this->user->id, $result->user_id);
    }

    public function test_get_all_comments_returns_empty_when_no_matches()
    {
        Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'content' => 'Regular comment'
        ]);

        $result = $this->service->getAllComments(['search' => 'NonexistentSearchTerm']);

        $this->assertEquals(0, $result->total());
        $this->assertEmpty($result->items());
    }

    public function test_comment_service_handles_multiple_filters()
    {
        $anotherUser = User::factory()->create();
        $anotherTask = Task::factory()->create(['project_id' => $this->project->id]);

        Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'content' => 'Target comment'
        ]);
        Comment::factory()->create([
            'task_id' => $anotherTask->id,
            'user_id' => $this->user->id,
            'content' => 'Wrong task'
        ]);
        Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $anotherUser->id,
            'content' => 'Wrong user'
        ]);

        $result = $this->service->getAllComments([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id
        ]);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('Target comment', $result->items()[0]->content);
    }

    public function test_get_task_comments_returns_paginated_results()
    {
        $anotherTask = Task::factory()->create(['project_id' => $this->project->id]);

        Comment::factory()->count(5)->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id
        ]);

        Comment::factory()->count(3)->create([
            'task_id' => $anotherTask->id,
            'user_id' => $this->user->id
        ]);

        $result = $this->service->getTaskComments($this->task->id, ['per_page' => 10]);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertEquals(5, $result->total());
        $this->assertEquals(10, $result->perPage());

        foreach ($result->items() as $comment) {
            $this->assertEquals($this->task->id, $comment->task_id);
        }
    }

    public function test_get_task_comments_with_search()
    {
        Comment::factory()->create([
            'content' => 'Task specific searchable comment',
            'task_id' => $this->task->id,
            'user_id' => $this->user->id
        ]);

        Comment::factory()->create([
            'content' => 'Another task comment',
            'task_id' => $this->task->id,
            'user_id' => $this->user->id
        ]);

        $result = $this->service->getTaskComments($this->task->id, ['search' => 'searchable']);

        $this->assertEquals(1, $result->total());
        $this->assertStringContainsString('searchable', $result->items()[0]->content);
    }

    public function test_get_task_comments_with_pagination_parameters()
    {
        Comment::factory()->count(15)->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id
        ]);

        $result = $this->service->getTaskComments($this->task->id, ['per_page' => 5, 'page' => 2]);

        $this->assertEquals(5, $result->perPage());
        $this->assertEquals(2, $result->currentPage());
        $this->assertEquals(15, $result->total());
    }

    public function test_get_task_comments_returns_empty_for_nonexistent_task()
    {
        $result = $this->service->getTaskComments(999999, []);

        $this->assertEquals(0, $result->total());
        $this->assertEmpty($result->items());
    }

    public function test_get_task_comments_sorts_by_created_at_desc()
    {
        $oldComment = Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'created_at' => now()->subDays(2)
        ]);

        $newComment = Comment::factory()->create([
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
            'created_at' => now()
        ]);

        $result = $this->service->getTaskComments($this->task->id, []);

        $this->assertEquals($newComment->id, $result->items()[0]->id);
        $this->assertEquals($oldComment->id, $result->items()[1]->id);
    }
}
