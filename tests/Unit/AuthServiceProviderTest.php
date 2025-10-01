<?php

namespace Tests\Unit;

use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Policies\CommentPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\TaskPolicy;
use App\Providers\AuthServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AuthServiceProviderTest extends TestCase
{
    use RefreshDatabase;

    private AuthServiceProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->provider = new AuthServiceProvider($this->app);
    }

    public function test_provider_has_correct_policies_mapping()
    {
        $reflection = new \ReflectionClass($this->provider);
        $policiesProperty = $reflection->getProperty('policies');
        $policiesProperty->setAccessible(true);
        $policies = $policiesProperty->getValue($this->provider);

        $expectedPolicies = [
            Project::class => ProjectPolicy::class,
            Task::class => TaskPolicy::class,
            Comment::class => CommentPolicy::class,
        ];

        $this->assertEquals($expectedPolicies, $policies);
    }

    public function test_boot_method_registers_policies()
    {
        // Boot the provider
        $this->provider->boot();

        // Check that policies are registered by testing if Gate can resolve them
        $this->assertNotNull(Gate::getPolicyFor(Project::class));
        $this->assertNotNull(Gate::getPolicyFor(Task::class));
        $this->assertNotNull(Gate::getPolicyFor(Comment::class));
        
        // Verify the correct policy classes are returned
        $this->assertInstanceOf(ProjectPolicy::class, Gate::getPolicyFor(Project::class));
        $this->assertInstanceOf(TaskPolicy::class, Gate::getPolicyFor(Task::class));
        $this->assertInstanceOf(CommentPolicy::class, Gate::getPolicyFor(Comment::class));
    }

    public function test_provider_extends_laravel_auth_service_provider()
    {
        $this->assertInstanceOf(
            \Illuminate\Foundation\Support\Providers\AuthServiceProvider::class,
            $this->provider
        );
    }

    public function test_policies_are_accessible_through_gate()
    {
        $this->provider->boot();

        // Create required roles
        $managerRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'manager']);
        $userRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'user']);

        // Create a test user with manager role (which has all permissions)
        $user = \App\Models\User::factory()->create();
        $user->assignRole('manager');

        // Test that policies are accessible by checking if Gate can resolve abilities
        // We test this by calling Gate::allows() which will use the registered policies
        $project = \App\Models\Project::factory()->create(['created_by' => $user->id]);
        $task = \App\Models\Task::factory()->create([
            'project_id' => $project->id,
            'assigned_to' => $user->id
        ]);
        $comment = \App\Models\Comment::factory()->create([
            'user_id' => $user->id, 
            'task_id' => $task->id
        ]);

        // Test Project policy abilities
        $this->assertTrue(Gate::forUser($user)->allows('viewAny', Project::class));
        $this->assertTrue(Gate::forUser($user)->allows('view', $project));
        $this->assertTrue(Gate::forUser($user)->allows('create', Project::class));
        $this->assertTrue(Gate::forUser($user)->allows('update', $project));
        $this->assertTrue(Gate::forUser($user)->allows('delete', $project));

        // Test Task policy abilities
        $this->assertTrue(Gate::forUser($user)->allows('viewAny', Task::class));
        $this->assertTrue(Gate::forUser($user)->allows('view', $task));
        $this->assertTrue(Gate::forUser($user)->allows('create', Task::class));
        $this->assertTrue(Gate::forUser($user)->allows('update', $task));
        $this->assertTrue(Gate::forUser($user)->allows('delete', $task));

        // Test Comment policy abilities
        $this->assertTrue(Gate::forUser($user)->allows('viewAny', Comment::class));
        $this->assertTrue(Gate::forUser($user)->allows('view', $comment));
        $this->assertTrue(Gate::forUser($user)->allows('create', Comment::class));
        $this->assertTrue(Gate::forUser($user)->allows('update', $comment));
        $this->assertTrue(Gate::forUser($user)->allows('delete', $comment));
    }

    public function test_policy_classes_exist()
    {
        $this->assertTrue(class_exists(ProjectPolicy::class));
        $this->assertTrue(class_exists(TaskPolicy::class));
        $this->assertTrue(class_exists(CommentPolicy::class));
    }

    public function test_model_classes_exist()
    {
        $this->assertTrue(class_exists(Project::class));
        $this->assertTrue(class_exists(Task::class));
        $this->assertTrue(class_exists(Comment::class));
    }

    public function test_provider_can_be_instantiated()
    {
        $provider = new AuthServiceProvider($this->app);
        $this->assertInstanceOf(AuthServiceProvider::class, $provider);
    }

    public function test_boot_method_exists_and_is_callable()
    {
        $this->assertTrue(method_exists($this->provider, 'boot'));
        $this->assertTrue(is_callable([$this->provider, 'boot']));
    }

    public function test_policies_property_is_protected()
    {
        $reflection = new \ReflectionClass($this->provider);
        $policiesProperty = $reflection->getProperty('policies');

        $this->assertTrue($policiesProperty->isProtected());
    }

    public function test_all_mapped_policies_are_valid_policy_classes()
    {
        $reflection = new \ReflectionClass($this->provider);
        $policiesProperty = $reflection->getProperty('policies');
        $policiesProperty->setAccessible(true);
        $policies = $policiesProperty->getValue($this->provider);

        foreach ($policies as $model => $policy) {
            // Check that model class exists
            $this->assertTrue(class_exists($model), "Model class {$model} does not exist");

            // Check that policy class exists
            $this->assertTrue(class_exists($policy), "Policy class {$policy} does not exist");

            // Check that model extends Eloquent Model
            $modelReflection = new \ReflectionClass($model);
            $this->assertTrue(
                $modelReflection->isSubclassOf(\Illuminate\Database\Eloquent\Model::class),
                "Model {$model} does not extend Eloquent Model"
            );
        }
    }
}
