<?php

namespace App\Http\Middleware;

use App\Tenancy\CompanyContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Company pages need a company. Its users have one; the super admin has one
 * only while viewing it, and may then read but never write.
 */
class EnsureCompanyMember
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isSuperAdmin()) {
            return $next($request);
        }

        if (CompanyContext::id() !== null) {
            abort_unless($request->isMethodSafe(), 403, __('app.errors.view_only'));

            return $next($request);
        }

        // Sign-in lands on the dashboard, so send them to their own home.
        abort_unless($request->routeIs('dashboard'), 403);

        return redirect()->route('companies.index');
    }
}
