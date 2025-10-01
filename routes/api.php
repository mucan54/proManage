<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\CommentController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Authentication routes (public)
Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

// Protected routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {

    // Authentication routes (authenticated)
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('user', [AuthController::class, 'user']);

    // Projects resource routes
    Route::apiResource('projects', ProjectController::class);

    // Tasks resource routes
    Route::apiResource('tasks', TaskController::class);

    // Comments resource routes
    Route::apiResource('comments', CommentController::class);

    // Nested resource routes for better API structure
    Route::prefix('projects/{project}')->group(function () {
        Route::get('tasks', [TaskController::class, 'projectTasks']);
    });

    Route::prefix('tasks/{task}')->group(function () {
        Route::get('comments', [CommentController::class, 'taskComments']);
        Route::post('comments', [CommentController::class, 'addCommentToTask']);
    });
});

// Health check route
Route::get('health', function () {
    return response()->json([
        'success' => true,
        'message' => 'API is running',
        'timestamp' => now()->format('Y-m-d, H:i:s'),
        'version' => config('app.version', '1.0.0'),
    ]);
});
