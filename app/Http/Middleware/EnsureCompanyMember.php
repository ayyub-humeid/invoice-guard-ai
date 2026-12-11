<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Company pages are for company users; the super admin has none of their data. */
class EnsureCompanyMember
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isSuperAdmin()) {
            return $next($request);
        }

        // Sign-in lands on the dashboard, so send them to their own home.
        abort_unless($request->routeIs('dashboard'), 403);

        return redirect()->route('companies.index');
    }
}
