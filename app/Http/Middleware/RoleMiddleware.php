<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'You do not have access to this area.');
        }

        if ($user->status === 'suspended') {
            auth()->logout();

            return redirect()->route('login')->withErrors(['email' => 'Your account has been suspended. Contact Terra support.']);
        }

        // Partners whose subscription is not active can only see their subscription page.
        if ($user->isPartner() && $user->status !== 'active' && ! $request->routeIs('partner.subscription*')) {
            return redirect()->route('partner.subscription')->with('warning', 'Your partner subscription is awaiting activation.');
        }

        return $next($request);
    }
}
