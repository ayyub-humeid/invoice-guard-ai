<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompanyRequest;
use App\Services\CompanyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function __construct(
        private readonly CompanyService $companies,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Companies/Index', [
            'companies' => $this->companies->list($request->query('search')),
            'filters'   => $request->only('search'),
        ]);
    }

    public function store(CompanyRequest $request): RedirectResponse
    {
        $this->companies->create($request->validated('name'), [
            'name'     => $request->validated('admin_name'),
            'email'    => $request->validated('admin_email'),
            'password' => $request->validated('admin_password'),
        ]);

        return back()->with('success', __('app.companies.created'));
    }
}
