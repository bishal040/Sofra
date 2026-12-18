<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks suspended or banned users (F-09, F-16, F-23).
 * Automatically reinstates a user whose temporary suspension has elapsed.
 */
class EnsureNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($user->status === UserStatus::Suspended && $user->suspended_until && $user->suspended_until->isPast()) {
            $user->forceFill([
                'status' => UserStatus::Active,
                'suspension_reason' => null,
                'suspended_until' => null,
            ])->save();

            return $next($request);
        }

        if ($user->isSuspended()) {
            $reason = $user->suspension_reason ?: 'Account suspended by platform policy.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $reason], 403);
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => "Your account is {$user->status->label()}: {$reason}",
            ]);
        }

        return $next($request);
    }
}
