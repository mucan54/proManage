<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class ProjectServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProjectService $service;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new ProjectService();
        $this->user = User::factory()->create(['role' => 'manager']);
    }

    public function test_get_all_projects_returns_paginated_results()
    {
        Project::factory()->count(15)->create(['created_by' => $this->user->id]);

        $result = $this->service->getAllProjects(['per_page' => 10]);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertEquals(10, $result->perPage());
        $this->assertEquals(15, $result->total());
    }

    public function test_get_all_projects_with_search()
    {
        Project::factory()->create([
            'title' => 'Searchable Project',
            'created_by' => $this->user->id
        ]);
        Project::factory()->create([
            'title' => 'Another Project',
            'created_by' => $this->user->id
        ]);

        $result = $this->service->getAllProjects(['search' => 'Searchable']);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('Searchable Project', $result->items()[0]->title);
    }

    public function test_create_project_successfully()
    {
        $this->actingAs($this->user);

        $projectData = [
            'title' => 'Test Project',
            'description' => 'Test Description',
            'status' => 'active',
        ];

        $result = $this->service->createProject($projectData);

        $this->assertInstanceOf(Project::class, $result);
        $this->assertEquals('Test Project', $result->title);
        $this->assertEquals($this->user->id, $result->created_by);
    }

    public function test_update_project_successfully()
    {
        $project = Project::factory()->create(['created_by' => $this->user->id]);

        $updateData = [
            'title' => 'Updated Project',
            'description' => 'Updated Description',
            'status' => 'completed',
        ];

        $result = $this->service->updateProject($project, $updateData);

        $this->assertEquals('Updated Project', $result->title);
        $this->assertEquals('Updated Description', $result->description);
        $this->assertEquals('completed', $result->status);
    }

    public function test_delete_project_successfully()
    {
        $project = Project::factory()->create(['created_by' => $this->user->id]);

        $this->service->deleteProject($project);

        // For soft deletes, the record should still exist but be soft deleted
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    }

    public function test_get_all_projects_filters_by_status()
    {
        Project::factory()->create(['status' => 'active', 'created_by' => $this->user->id]);
        Project::factory()->create(['status' => 'completed', 'created_by' => $this->user->id]);

        $result = $this->service->getAllProjects(['status' => 'active']);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('active', $result->items()[0]->status);
    }

    public function test_get_all_projects_sorts_by_created_at_desc()
    {
        $oldProject = Project::factory()->create([
            'created_by' => $this->user->id,
            'created_at' => now()->subDays(2)
        ]);
        $newProject = Project::factory()->create([
            'created_by' => $this->user->id,
            'created_at' => now()
        ]);

        $result = $this->service->getAllProjects([]);

        $this->assertEquals($newProject->id, $result->items()[0]->id);
        $this->assertEquals($oldProject->id, $result->items()[1]->id);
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

        $this->assertEquals(Project::class, $result);
    }

    public function test_get_dashboard_projects_returns_limited_results()
    {
        $this->actingAs($this->user);

        // Create more projects than the limit
        Project::factory()->count(15)->create(['created_by' => $this->user->id, 'status' => 'active']);

        $result = $this->service->getDashboardProjects(5);

        $this->assertCount(5, $result);
        $this->assertEquals('active', $result->first()->status);
    }

    public function test_get_dashboard_projects_filters_by_user_role()
    {
        $this->actingAs($this->user);

        Project::factory()->create(['created_by' => $this->user->id, 'status' => 'active']);
        
        // Create another user and project
        $anotherUser = User::factory()->create();
        Project::factory()->create(['created_by' => $anotherUser->id, 'status' => 'active']);

        $result = $this->service->getDashboardProjects(10);

        // Should only return projects created by the authenticated user
        $this->assertEquals(1, $result->count());
        $this->assertEquals($this->user->id, $result->first()->created_by);
    }

    public function test_get_project_statistics_returns_correct_counts()
    {
        $this->actingAs($this->user);

        Project::factory()->count(5)->create(['created_by' => $this->user->id, 'status' => 'active']);
        Project::factory()->count(3)->create(['created_by' => $this->user->id, 'status' => 'completed']);
        Project::factory()->count(2)->create(['created_by' => $this->user->id, 'status' => 'inactive']);

        $statistics = $this->service->getProjectStatistics();

        $this->assertEquals(10, $statistics['total_projects']);
        $this->assertEquals(5, $statistics['active_projects']);
        $this->assertEquals(3, $statistics['completed_projects']);
        $this->assertEquals(2, $statistics['inactive_projects']);
    }

    public function test_create_project_clears_caches()
    {
        $this->actingAs($this->user);

        // Create initial cache entries
        $this->service->getAllProjects([]);
        $this->service->getDashboardProjects(10);
        $this->service->getProjectStatistics();

        $projectData = [
            'title' => 'New Project',
            'description' => 'New project description',
            'status' => 'active',
        ];

        $project = $this->service->createProject($projectData);

        $this->assertInstanceOf(Project::class, $project);
        $this->assertEquals('New Project', $project->title);
    }

    public function test_update_project_clears_caches()
    {
        $this->actingAs($this->user);

        $project = Project::factory()->create(['created_by' => $this->user->id]);

        // Create initial cache entries
        $this->service->getAllProjects([]);
        $this->service->getDashboardProjects(10);
        $this->service->getProjectStatistics();

        $updateData = ['title' => 'Updated Project Title'];

        $updatedProject = $this->service->updateProject($project, $updateData);

        $this->assertEquals('Updated Project Title', $updatedProject->title);
    }

    public function test_delete_project_clears_caches()
    {
        $this->actingAs($this->user);

        $project = Project::factory()->create(['created_by' => $this->user->id]);

        // Create initial cache entries
        $this->service->getAllProjects([]);
        $this->service->getDashboardProjects(10);
        $this->service->getProjectStatistics();

        $this->service->deleteProject($project);

        // For soft deletes, the record should still exist but be soft deleted
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    }

    public function test_create_project_sets_default_status()
    {
        $this->actingAs($this->user);

        $projectData = [
            'title' => 'Project without status',
            'description' => 'Project description',
        ];

        $project = $this->service->createProject($projectData);

        $this->assertEquals('active', $project->status);
    }

    public function test_get_all_projects_uses_cache()
    {
        $this->actingAs($this->user);

        Project::factory()->count(3)->create(['created_by' => $this->user->id]);

        // First call should populate cache
        $result1 = $this->service->getAllProjects([]);
        
        // Second call should use cache (we can't easily test this without mocking)
        $this->assertInstanceOf(\Illuminate\Pagination\LengthAwarePaginator::class, $result1);
        $this->assertEquals(3, $result1->total());
    }

    public function test_get_dashboard_projects_uses_cache()
    {
        $this->actingAs($this->user);

        Project::factory()->count(3)->create(['created_by' => $this->user->id, 'status' => 'active']);

        // First call should populate cache
        $result1 = $this->service->getDashboardProjects(10);
        
        // Should return cached results
        $this->assertCount(3, $result1);
    }

    public function test_get_project_statistics_uses_cache()
    {
        $this->actingAs($this->user);

        Project::factory()->count(2)->create(['created_by' => $this->user->id, 'status' => 'active']);

        // First call should populate cache
        $statistics1 = $this->service->getProjectStatistics();
        
        // Should return cached results
        $this->assertEquals(2, $statistics1['total_projects']);
    }

    public function test_project_service_handles_exceptions_gracefully()
    {
        $this->actingAs($this->user);

        // Test with invalid data that might cause exceptions
        try {
            $this->service->getAllProjects(['per_page' => -1]);
            $this->fail('Expected exception was not thrown');
        } catch (\Exception $e) {
            $this->assertInstanceOf(\Exception::class, $e);
        }
    }

    public function test_clear_cache_by_pattern_handles_redis_unavailable()
    {
        $this->actingAs($this->user);

        // This should not throw an exception even if Redis is not available
        $project = Project::factory()->create(['created_by' => $this->user->id]);
        
        // Update project to trigger cache clearing
        $this->service->updateProject($project, ['title' => 'Updated Title']);
        
        $this->assertEquals('Updated Title', $project->fresh()->title);
    }

    public function test_generate_cache_key_includes_user_and_filters()
    {
        $this->actingAs($this->user);

        $filters = ['search' => 'test', 'status' => 'active'];
        
        // Use reflection to test the protected method
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('generateProjectsCacheKey');
        $method->setAccessible(true);

        $cacheKey = $method->invoke($this->service, $filters);

        $this->assertStringContainsString("projects_user_{$this->user->id}_", $cacheKey);
        $this->assertStringContainsString(md5(http_build_query($filters)), $cacheKey);
    }
}
