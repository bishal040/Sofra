<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RBAC guard: returns 403 when the authenticated user's role is not allowed (NFR-8).
 * Usage: middleware('role:donor') or middleware('role:recipient,ngo').
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Authentication required.');
        }

        // Support both role:a,b and role:a|b
        $allowed = [];
        foreach ($roles as $r) {
            foreach (preg_split('/[|,]/', $r) ?: [] as $part) {
                $trimmed = trim($part);
                if ($trimmed !== '') {
                    $allowed[] = $trimmed;
                }
            }
        }

        if (! in_array($user->role?->value, $allowed, true)) {
            abort(403, 'You do not have permission to access this resource.');
        }

        return $next($request);
    }
}
