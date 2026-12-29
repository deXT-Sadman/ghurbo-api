<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restrict a route to one or more roles, e.g. ->middleware('role:admin,operator').
 */
class EnsureRole
{
    use ApiResponse;

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return $this->error('Unauthenticated.', null, 401);
        }

        if ($roles !== [] && ! in_array($user->role, $roles, true)) {
            return $this->error('Forbidden. Insufficient role.', ['role' => $roles], 403);
        }

        return $next($request);
    }
}
