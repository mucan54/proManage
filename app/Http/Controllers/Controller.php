<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

abstract class Controller
{
    use AuthorizesRequests;
    use DispatchesJobs;
    use ValidatesRequests;

    public $filters = [];

    /**
     * Get tabulator search key from request
     *
     * @param Request $request
     * @return string
     * @throws ValidationException
     */
    public function getTabulatorSearchKey(Request $request): string
    {
        $this->filters = $this->validate($request, [
            'size' => 'nullable|integer',
            'filter.0.value' => 'nullable|string|max:255',
        ]);

        return Arr::get($this->filters, 'filter.0.value', '');
    }

    /**
     * Return a successful response with data
     *
     * @param mixed $data
     * @param string $message
     * @param int $statusCode
     * @return \Illuminate\Http\JsonResponse
     */
    protected function successfulResponse($data, string $message = 'Success', int $statusCode = Response::HTTP_OK)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => now()->format('Y-m-d, H:i:s'),
            'execution_time' => (defined('LARAVEL_START') ? (microtime(true) - LARAVEL_START) * 1000 : 0) . ' ms',
        ], $statusCode);
    }

    /**
     * Return an error response
     *
     * @param string $message
     * @param array $errors
     * @param int $statusCode
     * @return \Illuminate\Http\JsonResponse
     */
    protected function errorResponse(string $message, array $errors = [], int $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'timestamp' => now()->format('Y-m-d, H:i:s'),
            'execution_time' => (defined('LARAVEL_START') ? (microtime(true) - LARAVEL_START) * 1000 : 0) . ' ms',
        ], $statusCode);
    }

    /**
     * Return paginated response
     *
     * @param mixed $data
     * @param int $total
     * @param string $message
     * @return \Illuminate\Http\JsonResponse
     */
    protected function jsonResponseWithPagination($data, int $total, string $message = 'Success')
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'total' => $total,
            'timestamp' => now()->format('Y-m-d, H:i:s'),
            'execution_time' => (defined('LARAVEL_START') ? (microtime(true) - LARAVEL_START) * 1000 : 0) . ' ms'
        ]);
    }
}
