<?php
namespace App\Http\Controllers;

use App\Http\Requests\Task\IndexRequest;
use App\Http\Requests\Task\ShowRequest;
use App\Http\Requests\Task\StoreRequest;
use App\Http\Requests\Task\UpdateRequest;
use App\Http\Requests\Task\DestroyRequest;
use App\Models\Task;
use App\Models\Project;
use App\Services\TaskService;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    /**
     * Create a new controller instance
     *
     * @param TaskService $taskService
     */
    public function __construct(private TaskService $taskService)
    {
    }

    /**
     * Display a listing of tasks with search and pagination
     *
     * @param IndexRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(IndexRequest $request)
    {
        $tasks = $this->taskService->getAllTasks($request->validated());

        return $this->jsonResponseWithPagination(
            $tasks->items(),
            $tasks->total(),
            __('Tasks retrieved successfully')
        );
    }

    /**
     * Display the specified task
     *
     * @param ShowRequest $request
     * @param Task $task
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(ShowRequest $request, Task $task)
    {
        return $this->successfulResponse(
            $task->load(['project', 'user', 'comments.user']),
            __('Task retrieved successfully')
        );
    }

    /**
     * Store a newly created task
     *
     * @param StoreRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreRequest $request)
    {
        $task = $this->taskService->createTask($request->validated());

        return $this->successfulResponse(
            $task->load(['project', 'user']),
            __('Task created successfully'),
            201
        );
    }

    /**
     * Update the specified task
     *
     * @param UpdateRequest $request
     * @param Task $task
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateRequest $request, Task $task)
    {
        $task = $this->taskService->updateTask($task, $request->validated());

        return $this->successfulResponse(
            $task->load(['project', 'user']),
            __('Task updated successfully')
        );
    }

    /**
     * Remove the specified task from storage
     *
     * @param DestroyRequest $request
     * @param Task $task
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(DestroyRequest $request, Task $task)
    {
        $this->taskService->deleteTask($task);

        return $this->successfulResponse(
            null,
            __('Task deleted successfully')
        );
    }

    /**
     * Get all tasks for a specific project
     *
     * @param Request $request
     * @param Project $project
     * @return \Illuminate\Http\JsonResponse
     */
    public function projectTasks(Request $request, Project $project)
    {

        $filters = $request->all();
        $filters['project_id'] = $project->id;

        $tasks = $this->taskService->getAllTasks($filters);

        return $this->jsonResponseWithPagination(
            $tasks->items(),
            $tasks->total(),
            __('Project tasks retrieved successfully')
        );
    }
}
