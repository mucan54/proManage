<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

            // Run the roles and permissions seeder
        $this->seed(\Database\Seeders\RolesPermissionsSeeder::class);

        $this->user = User::factory()->create(['role' => 'manager']);
        $this->user->assignRole('manager');
        $this->token = $this->user->createToken('test-token')->plainTextToken;
    }

    public function test_authenticated_user_can_create_project()
    {
        $projectData = [
            'title' => 'Test Project',
            'description' => 'This is a test project description',
            'status' => 'active',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/projects', $projectData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'description',
                    'status',
                    'created_by',
                    'created_at',
                    'updated_at',
                ],
            ]);

        $this->assertDatabaseHas('projects', [
            'title' => 'Test Project',
            'description' => 'This is a test project description',
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);
    }

    public function test_unauthenticated_user_cannot_create_project()
    {
        $projectData = [
            'name' => 'Test Project',
            'description' => 'This is a test project description',
            'status' => 'active',
        ];

        $response = $this->postJson('/api/projects', $projectData);

        $response->assertStatus(401);
    }

    public function test_project_creation_requires_name()
    {
        $projectData = [
            'description' => 'This is a test project description',
            'status' => 'active',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/projects', $projectData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    public function test_project_creation_with_invalid_status()
    {
        $projectData = [
            'name' => 'Test Project',
            'description' => 'This is a test project description',
            'status' => 'invalid_status',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/projects', $projectData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_user_can_list_projects()
    {
        // Create some test projects
        Project::factory()->count(5)->create([
            'created_by' => $this->user->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/projects');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'description',
                        'status',
                        'created_by',
                        'created_at',
                        'updated_at',
                    ],
                ],
                'total',
                'timestamp',
                'execution_time',
            ]);
    }

    public function test_user_can_view_specific_project()
    {
        $project = Project::factory()->create([
            'created_by' => $this->user->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson("/api/projects/{$project->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'description',
                    'status',
                    'created_by',
                    'created_at',
                    'updated_at',
                    'creator',
                    'tasks',
                ],
            ]);
    }

    public function test_user_can_update_own_project()
    {
        $project = Project::factory()->create([
            'created_by' => $this->user->id,
        ]);

        $updateData = [
            'title' => 'Updated Project Name',
            'description' => 'Updated description',
            'status' => 'completed',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson("/api/projects/{$project->id}", $updateData);

        $response->assertStatus(200);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'title' => 'Updated Project Name',
            'description' => 'Updated description',
            'status' => 'completed',
        ]);
    }

    public function test_user_can_delete_own_project()
    {
        $project = Project::factory()->create([
            'created_by' => $this->user->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->deleteJson("/api/projects/{$project->id}");

        $response->assertStatus(200);

        // For soft deletes, we need to check if the deleted_at column is set
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
        ]);
        
        // Verify it's soft deleted
        $this->assertSoftDeleted('projects', [
            'id' => $project->id,
        ]);
    }

    public function test_project_creation_sets_creator_correctly()
    {
        $projectData = [
            'title' => 'Test Project',
            'description' => 'This is a test project description',
            'status' => 'active',
        ];

        $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/projects', $projectData);

        $project = Project::where('title', 'Test Project')->first();
        $this->assertEquals($this->user->id, $project->created_by);
    }

    public function test_project_list_supports_pagination()
    {
        Project::factory()->count(15)->create(['created_by' => $this->user->id]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/projects?per_page=10');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'total',
            ]);

        $responseData = $response->json();
        $this->assertCount(10, $responseData['data']);
        $this->assertEquals(15, $responseData['total']);
    }

    public function test_project_list_supports_search()
    {
        // Create projects with specific titles
        Project::factory()->create([
            'title' => 'Searchable Project',
            'description' => 'This project should be found',
            'created_by' => $this->user->id,
        ]);

        Project::factory()->count(5)->create([
            'created_by' => $this->user->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/projects?search=Searchable');

        $response->assertStatus(200);

        $responseData = $response->json();
        $this->assertEquals(1, $responseData['total']);
        $this->assertEquals('Searchable Project', $responseData['data'][0]['title']);
    }
}
