<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sends a user who has not finished the first-time questionnaire to it. Administrators skip it. */
class EnsureOnboarded
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->role !== 'admin' && ! $user->onboarded_at && ! $request->routeIs('onboarding.*', 'logout')) {
            return redirect()->route('onboarding.show');
        }

        return $next($request);
    }
}