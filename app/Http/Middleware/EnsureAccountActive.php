<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pending, rejected and suspended accounts may sign in, but can only reach
 * their account-status page (to submit verification) until approved.
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            if ($request->expectsJson()) {
                abort(403, 'Your account is not active.');
            }

            return redirect()->route('account.status');
        }

        return $next($request);
    }
}
