<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffAccess
{
    public function handle(Request $request, Closure $next, string $role = 'staff'): Response
    {
        $user = $request->user();
        // Any active internal account passes the baseline guard; fine-grained
        // authorisation is enforced by the `can:` ability middleware per route.
        abort_unless($user && $user->is_active && in_array($user->role, User::ROLES, true), 403);
        if ($role === 'admin') {
            abort_unless($user->isAdmin(), 403);
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        return $response;
    }
}
