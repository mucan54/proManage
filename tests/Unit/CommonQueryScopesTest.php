<?php

namespace Tests\Unit;

use App\Traits\CommonQueryScopes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CommonQueryScopesTest extends TestCase
{
    use RefreshDatabase;

    private $model;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a test model that uses the trait
        $this->model = new class extends Model {
            use CommonQueryScopes;

            protected $table = 'test_models';
            protected $fillable = ['title', 'description', 'status'];
            public $timestamps = false;
        };

        // Create the test table
        Schema::create('test_models', function ($table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status');
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('test_models');
        parent::tearDown();
    }

    public function test_filter_by_status_with_single_status()
    {
        // Create test data
        $this->model->create(['title' => 'Test 1', 'status' => 'active']);
        $this->model->create(['title' => 'Test 2', 'status' => 'inactive']);
        $this->model->create(['title' => 'Test 3', 'status' => 'active']);

        $query = $this->model->newQuery();
        $result = $query->filterByStatus('active')->get();

        $this->assertCount(2, $result);
        $this->assertTrue($result->every(function ($item) {
            return $item->status === 'active';
        }));
    }

    public function test_filter_by_status_with_array_of_statuses()
    {
        // Create test data
        $this->model->create(['title' => 'Test 1', 'status' => 'active']);
        $this->model->create(['title' => 'Test 2', 'status' => 'inactive']);
        $this->model->create(['title' => 'Test 3', 'status' => 'pending']);
        $this->model->create(['title' => 'Test 4', 'status' => 'completed']);

        $query = $this->model->newQuery();
        $result = $query->filterByStatus(['active', 'pending'])->get();

        $this->assertCount(2, $result);
        $this->assertTrue($result->every(function ($item) {
            return in_array($item->status, ['active', 'pending']);
        }));
    }

    public function test_search_by_title()
    {
        // Create test data
        $this->model->create(['title' => 'Laravel Project', 'status' => 'active']);
        $this->model->create(['title' => 'Vue.js Application', 'status' => 'active']);
        $this->model->create(['title' => 'React Component', 'status' => 'active']);

        $query = $this->model->newQuery();
        $result = $query->searchByTitle('Laravel')->get();

        $this->assertCount(1, $result);
        $this->assertEquals('Laravel Project', $result->first()->title);
    }

    public function test_search_by_title_partial_match()
    {
        // Create test data
        $this->model->create(['title' => 'Project Management System', 'status' => 'active']);
        $this->model->create(['title' => 'Task Manager', 'status' => 'active']);
        $this->model->create(['title' => 'User Management', 'status' => 'active']);

        $query = $this->model->newQuery();
        $result = $query->searchByTitle('Management')->get();

        $this->assertCount(2, $result);
        $this->assertTrue($result->pluck('title')->contains('Project Management System'));
        $this->assertTrue($result->pluck('title')->contains('User Management'));
    }

    public function test_filter_by_statuses()
    {
        // Create test data
        $this->model->create(['title' => 'Test 1', 'status' => 'active']);
        $this->model->create(['title' => 'Test 2', 'status' => 'inactive']);
        $this->model->create(['title' => 'Test 3', 'status' => 'pending']);
        $this->model->create(['title' => 'Test 4', 'status' => 'completed']);

        $query = $this->model->newQuery();
        $result = $query->filterByStatuses(['active', 'completed'])->get();

        $this->assertCount(2, $result);
        $this->assertTrue($result->every(function ($item) {
            return in_array($item->status, ['active', 'completed']);
        }));
    }

    public function test_search_by_title_insensitive()
    {
        // Create test data
        $this->model->create(['title' => 'Laravel Project', 'status' => 'active']);
        $this->model->create(['title' => 'Vue.js Application', 'status' => 'active']);

        $query = $this->model->newQuery();
        $result = $query->searchByTitleInsensitive('LARAVEL')->get();

        $this->assertCount(1, $result);
        $this->assertEquals('Laravel Project', $result->first()->title);
    }

    public function test_search_by_title_insensitive_mixed_case()
    {
        // Create test data
        $this->model->create(['title' => 'PROJECT management', 'status' => 'active']);
        $this->model->create(['title' => 'Task Manager', 'status' => 'active']);

        $query = $this->model->newQuery();
        $result = $query->searchByTitleInsensitive('project')->get();

        $this->assertCount(1, $result);
        $this->assertEquals('PROJECT management', $result->first()->title);
    }

    public function test_exclude_status_with_single_status()
    {
        // Create test data
        $this->model->create(['title' => 'Test 1', 'status' => 'active']);
        $this->model->create(['title' => 'Test 2', 'status' => 'inactive']);
        $this->model->create(['title' => 'Test 3', 'status' => 'pending']);

        $query = $this->model->newQuery();
        $result = $query->excludeStatus('inactive')->get();

        $this->assertCount(2, $result);
        $this->assertTrue($result->every(function ($item) {
            return $item->status !== 'inactive';
        }));
    }

    public function test_exclude_status_with_array_of_statuses()
    {
        // Create test data
        $this->model->create(['title' => 'Test 1', 'status' => 'active']);
        $this->model->create(['title' => 'Test 2', 'status' => 'inactive']);
        $this->model->create(['title' => 'Test 3', 'status' => 'pending']);
        $this->model->create(['title' => 'Test 4', 'status' => 'completed']);

        $query = $this->model->newQuery();
        $result = $query->excludeStatus(['inactive', 'pending'])->get();

        $this->assertCount(2, $result);
        $this->assertTrue($result->every(function ($item) {
            return !in_array($item->status, ['inactive', 'pending']);
        }));
    }

    public function test_search_by_title_and_description()
    {
        // Create test data
        $this->model->create([
            'title' => 'Laravel Project',
            'description' => 'A web application built with PHP',
            'status' => 'active'
        ]);
        $this->model->create([
            'title' => 'Vue.js App',
            'description' => 'Frontend application using Laravel API',
            'status' => 'active'
        ]);
        $this->model->create([
            'title' => 'React Component',
            'description' => 'Reusable UI component',
            'status' => 'active'
        ]);

        $query = $this->model->newQuery();
        $result = $query->searchByTitleAndDescription('Laravel')->get();

        $this->assertCount(2, $result);
        $this->assertTrue($result->pluck('title')->contains('Laravel Project'));
        $this->assertTrue($result->pluck('title')->contains('Vue.js App'));
    }

    public function test_search_by_title_and_description_matches_description_only()
    {
        // Create test data
        $this->model->create([
            'title' => 'Web Application',
            'description' => 'Built with Laravel framework',
            'status' => 'active'
        ]);
        $this->model->create([
            'title' => 'Mobile App',
            'description' => 'React Native application',
            'status' => 'active'
        ]);

        $query = $this->model->newQuery();
        $result = $query->searchByTitleAndDescription('Laravel')->get();

        $this->assertCount(1, $result);
        $this->assertEquals('Web Application', $result->first()->title);
    }

    public function test_active_scope()
    {
        // Create test data
        $this->model->create(['title' => 'Test 1', 'status' => 'active']);
        $this->model->create(['title' => 'Test 2', 'status' => 'inactive']);
        $this->model->create(['title' => 'Test 3', 'status' => 'active']);

        $query = $this->model->newQuery();
        $result = $query->active()->get();

        $this->assertCount(2, $result);
        $this->assertTrue($result->every(function ($item) {
            return $item->status === 'active';
        }));
    }

    public function test_scopes_can_be_chained()
    {
        // Create test data
        $this->model->create([
            'title' => 'Laravel Project',
            'description' => 'Active project',
            'status' => 'active'
        ]);
        $this->model->create([
            'title' => 'Vue Project',
            'description' => 'Inactive project',
            'status' => 'inactive'
        ]);
        $this->model->create([
            'title' => 'Laravel API',
            'description' => 'Another project',
            'status' => 'active'
        ]);

        $query = $this->model->newQuery();
        $result = $query->searchByTitle('Laravel')->filterByStatus('active')->get();

        $this->assertCount(2, $result);
        $this->assertTrue($result->every(function ($item) {
            return $item->status === 'active' && str_contains($item->title, 'Laravel');
        }));
    }

    public function test_search_returns_empty_when_no_matches()
    {
        // Create test data
        $this->model->create(['title' => 'Laravel Project', 'status' => 'active']);
        $this->model->create(['title' => 'Vue.js Application', 'status' => 'active']);

        $query = $this->model->newQuery();
        $result = $query->searchByTitle('Angular')->get();

        $this->assertCount(0, $result);
    }

    public function test_filter_by_status_returns_empty_when_no_matches()
    {
        // Create test data
        $this->model->create(['title' => 'Test 1', 'status' => 'active']);
        $this->model->create(['title' => 'Test 2', 'status' => 'inactive']);

        $query = $this->model->newQuery();
        $result = $query->filterByStatus('pending')->get();

        $this->assertCount(0, $result);
    }
}
