<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Areas only the super admin may touch: admin accounts, plans, settings, impersonation. */
class SuperAdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Only the super admin can access this area.');

        return $next($request);
    }
}
