<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogUserActivity
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $userId = auth()->id() ?? 'guest';
        $endpoint = $request->getPathInfo();
        $method = $request->getMethod();
        $timestamp = now()->toISOString();

        Log::info('User Activity', [
            'user_id' => $userId,
            'endpoint' => $endpoint,
            'method' => $method,
            'timestamp' => $timestamp,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        return $next($request);
    }
}
