<?php
namespace App\Http\Controllers;

use App\Http\Requests\Comment\IndexRequest;
use App\Http\Requests\Comment\ShowRequest;
use App\Http\Requests\Comment\StoreRequest;
use App\Http\Requests\Comment\StoreTaskCommentRequest;
use App\Http\Requests\Comment\UpdateRequest;
use App\Http\Requests\Comment\DestroyRequest;
use App\Models\Comment;
use App\Services\CommentService;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    /**
     * Create a new controller instance
     *
     * @param CommentService $commentService
     */
    public function __construct(private CommentService $commentService)
    {
    }

    /**
     * Display a listing of comments with search and pagination
     *
     * @param IndexRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(IndexRequest $request)
    {
        $comments = $this->commentService->getAllComments($request->validated());

        return $this->jsonResponseWithPagination(
            $comments->items(),
            $comments->total(),
            __('Comments retrieved successfully')
        );
    }

    /**
     * Display the specified comment
     *
     * @param ShowRequest $request
     * @param Comment $comment
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(ShowRequest $request, Comment $comment)
    {
        return $this->successfulResponse(
            $comment->load(['user', 'task.project']),
            __('Comment retrieved successfully')
        );
    }

    /**
     * Store a newly created comment
     *
     * @param StoreRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreRequest $request)
    {
        $comment = $this->commentService->createComment($request->validated());

        return $this->successfulResponse(
            $comment->load(['user', 'task']),
            __('Comment created successfully'),
            201
        );
    }

    /**
     * Update the specified comment
     *
     * @param UpdateRequest $request
     * @param Comment $comment
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateRequest $request, Comment $comment)
    {
        $comment = $this->commentService->updateComment($comment, $request->validated());

        return $this->successfulResponse(
            $comment->load(['user', 'task']),
            __('Comment updated successfully')
        );
    }

    /**
     * Remove the specified comment from storage
     *
     * @param DestroyRequest $request
     * @param Comment $comment
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(DestroyRequest $request, Comment $comment)
    {
        $this->commentService->deleteComment($comment);

        return $this->successfulResponse(
            null,
            __('Comment deleted successfully')
        );
    }

    /**
     * Get all comments for a specific task
     *
     * @param Request $request
     * @param int $taskId
     * @return \Illuminate\Http\JsonResponse
     */
    public function taskComments(Request $request, int $taskId)
    {
        $comments = $this->commentService->getTaskComments($taskId, $request->all());

        return $this->jsonResponseWithPagination(
            $comments->items(),
            $comments->total(),
            __('Task comments retrieved successfully')
        );
    }

    /**
     * Add a comment to a specific task
     *
     * @param StoreTaskCommentRequest $request
     * @param int $taskId
     * @return \Illuminate\Http\JsonResponse
     */
    public function addCommentToTask(StoreTaskCommentRequest $request, int $taskId)
    {
        // Check if task exists first
        $task = \App\Models\Task::find($taskId);
        if (!$task) {
            return $this->errorResponse('Task not found', [], 404);
        }

        $data = $request->validated();
        $data['task_id'] = $taskId;

        $comment = $this->commentService->createComment($data);

        return $this->successfulResponse(
            $comment->load(['user']),
            __('Comment added to task successfully'),
            201
        );
    }
}
