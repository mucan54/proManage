<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param Request $request
     * @param Throwable $e
     * @return Response|JsonResponse
     */
    public function render($request, Throwable $e)
    {
        // Handle API requests with JSON responses
        if ($request->expectsJson()) {
            return $this->handleApiException($request, $e);
        }

        return parent::render($request, $e);
    }

    /**
     * Handle API exceptions with standardized JSON responses
     *
     * @param Request $request
     * @param Throwable $e
     * @return JsonResponse
     */
    protected function handleApiException(Request $request, Throwable $e): JsonResponse
    {
        $statusCode = $this->getStatusCode($e);
        $message = $this->getMessage($e);
        $errors = $this->getErrors($e);

        // Provide fallback for LARAVEL_START constant if not defined
        $startTime = defined('LARAVEL_START') ? LARAVEL_START : $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true);

        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'timestamp' => now()->format('Y-m-d, H:i:s'),
            'execution_time' => (microtime(true) - $startTime) * 1000 . ' ms',
        ], $statusCode);
    }

    /**
     * Get the status code for the exception
     *
     * @param Throwable $e
     * @return int
     */
    protected function getStatusCode(Throwable $e): int
    {
        if ($e instanceof ValidationException) {
            return Response::HTTP_UNPROCESSABLE_ENTITY;
        }

        if ($e instanceof NotFoundHttpException) {
            return Response::HTTP_NOT_FOUND;
        }

        if ($e instanceof AccessDeniedHttpException) {
            return Response::HTTP_FORBIDDEN;
        }

        if (method_exists($e, 'getStatusCode')) {
            return $e->getStatusCode();
        }

        return Response::HTTP_INTERNAL_SERVER_ERROR;
    }

    /**
     * Get the error message for the exception
     *
     * @param Throwable $e
     * @return string
     */
    protected function getMessage(Throwable $e): string
    {
        if ($e instanceof ValidationException) {
            return __('The given data was invalid.');
        }

        if ($e instanceof NotFoundHttpException) {
            return __('Resource not found.');
        }

        if ($e instanceof AccessDeniedHttpException) {
            return __('This action is unauthorized.');
        }

        return config('app.debug') ? $e->getMessage() : __('Something went wrong.');
    }

    /**
     * Get the errors array for the exception
     *
     * @param Throwable $e
     * @return array
     */
    protected function getErrors(Throwable $e): array
    {
        if ($e instanceof ValidationException) {
            return $e->errors();
        }

        // For NotFoundHttpException and AccessDeniedHttpException, always return empty errors
        if ($e instanceof NotFoundHttpException || $e instanceof AccessDeniedHttpException) {
            return [];
        }

        if (config('app.debug')) {
            return [
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => collect($e->getTrace())->map(function ($trace) {
                    return [
                        'file' => $trace['file'] ?? null,
                        'line' => $trace['line'] ?? null,
                        'function' => $trace['function'] ?? null,
                        'class' => $trace['class'] ?? null,
                    ];
                })->take(5)->all(),
            ];
        }

        return [];
    }
}
