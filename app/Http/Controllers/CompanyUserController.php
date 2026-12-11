<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesUsers;
use App\Http\Requests\UserRequest;
use App\Models\Company;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/** The super admin managing one company's users. `{member}` is bound inside that company. */
class CompanyUserController extends Controller
{
    use ManagesUsers;

    public function __construct(
        private readonly UserService $users,
    ) {}

    public function index(Request $request, Company $company): Response
    {
        return $this->usersPage($request, $this->users, $company, "/companies/{$company->id}/users", $company);
    }

    public function store(UserRequest $request, Company $company): RedirectResponse
    {
        return $this->addUser($request, $this->users, $company);
    }

    public function update(UserRequest $request, Company $company, User $member): RedirectResponse
    {
        return $this->changeUser(fn () => $this->users->update($request->user(), $member, $request->validated()), 'updated');
    }

    public function deactivate(Request $request, Company $company, User $member): RedirectResponse
    {
        return $this->changeUser(fn () => $this->users->deactivate($request->user(), $member), 'deactivated');
    }

    public function activate(Request $request, Company $company, User $member): RedirectResponse
    {
        return $this->changeUser(fn () => $this->users->activate($request->user(), $member), 'activated');
    }
}
