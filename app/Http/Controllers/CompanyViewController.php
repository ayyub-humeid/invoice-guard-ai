<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Tenancy\CompanyContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** The super admin entering and leaving a read-only view of one company. */
class CompanyViewController extends Controller
{
    public function store(Request $request, Company $company): RedirectResponse
    {
        $request->session()->put(CompanyContext::VIEWING, $company->id);

        // Looking into a customer's data leaves a trace.
        Log::info('Super admin opened a company view', ['user' => $request->user()->id, 'company' => $company->id]);

        return redirect()->route('dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->forget(CompanyContext::VIEWING);

        return redirect()->route('companies.index');
    }
}
