<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    /**
     * Handle an incoming request.
     * The $permission parameter is passed in the route definition.
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        // Check if the user is logged in and if the role has the required permission.
        if (!$user || !$user->role || !$user->role->hasPermission(\App\Models\Permission::from($permission))) {
            // Optionally, you can return a 403 Forbidden response.
            abort(403, 'Unauthorized action.');
        }
        return $next($request);
    }
}
