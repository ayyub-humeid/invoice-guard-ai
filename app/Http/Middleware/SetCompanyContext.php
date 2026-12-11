<?php

namespace App\Http\Middleware;

use App\Tenancy\CompanyContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Records the user's company so jobs dispatched by this request inherit it. */
class SetCompanyContext
{
    public function handle(Request $request, Closure $next): Response
    {
        CompanyContext::set($request->user()?->company_id);

        return $next($request);
    }
}
