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

        // Operators (partners, independent agents) whose subscription is not active can only see their subscription page.
        // An operator whose subscription has run out drops back to pending until they renew.
        if ($user->isOperator() && $user->status === 'active') {
            $sub = $user->activeSubscription;
            if (! $sub || ($sub->ends_at && $sub->ends_at->lt(today()))) {
                $sub?->update(['status' => 'expired']);
                $user->update(['status' => 'pending']);
            }
        }

        $subscriptionRoute = $user->roomPrefix().'.subscription';
        if ($user->isOperator() && $user->status !== 'active' && ! $request->routeIs($subscriptionRoute.'*')) {
            return redirect()->route($subscriptionRoute)->with('warning', 'Your subscription is awaiting activation.');
        }

        return $next($request);
    }
}
