<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Showcase protection: when DEMO_MODE is enabled, demo accounts
 * (*@ghurbo.demo) may not perform destructive (DELETE) actions.
 */
class DemoModeMiddleware
{
    use ApiResponse;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $isDemoUser = $user !== null
            && is_string($user->email)
            && str_ends_with($user->email, '@ghurbo.demo');

        if (config('app.demo_mode') && $isDemoUser && $request->isMethod('DELETE')) {
            return $this->error('Destructive actions are disabled in demo mode.', ['demo_mode' => true], 403);
        }

        return $next($request);
    }
}
