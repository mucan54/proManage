<?php
namespace App\Http\Controllers;

use App\Http\Requests\Project\IndexRequest;
use App\Http\Requests\Project\ShowRequest;
use App\Http\Requests\Project\StoreRequest;
use App\Http\Requests\Project\UpdateRequest;
use App\Http\Requests\Project\DestroyRequest;
use App\Models\Project;
use App\Services\ProjectService;

class ProjectController extends Controller
{
    /**
     * Create a new controller instance
     *
     * @param ProjectService $projectService
     */
    public function __construct(private ProjectService $projectService)
    {
    }

    /**
     * Display a listing of projects with search and pagination
     *
     * @param IndexRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(IndexRequest $request)
    {
        $projects = $this->projectService->getAllProjects($request->validated());

        return $this->jsonResponseWithPagination(
            $projects->items(),
            $projects->total(),
            __('Projects retrieved successfully')
        );
    }

    /**
     * Display the specified project
     *
     * @param ShowRequest $request
     * @param Project $project
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(ShowRequest $request, Project $project)
    {
        return $this->successfulResponse(
            $project->load(['creator', 'tasks']),
            __('Project retrieved successfully')
        );
    }

    /**
     * Store a newly created project
     *
     * @param StoreRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreRequest $request)
    {
        $project = $this->projectService->createProject($request->validated());

        return $this->successfulResponse(
            $project,
            __('Project created successfully'),
            201
        );
    }

    /**
     * Update the specified project
     *
     * @param UpdateRequest $request
     * @param Project $project
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateRequest $request, Project $project)
    {
        $project = $this->projectService->updateProject($project, $request->validated());

        return $this->successfulResponse(
            $project,
            __('Project updated successfully')
        );
    }

    /**
     * Remove the specified project from storage
     *
     * @param DestroyRequest $request
     * @param Project $project
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(DestroyRequest $request, Project $project)
    {
        $this->projectService->deleteProject($project);

        return $this->successfulResponse(
            null,
            __('Project deleted successfully')
        );
    }
}
