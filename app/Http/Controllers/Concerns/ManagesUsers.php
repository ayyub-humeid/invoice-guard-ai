<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\UserRole;
use App\Http\Requests\UserRequest;
use App\Models\Company;
use App\Services\UserService;
use Closure;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The users screen, shared by a company admin's page and the super admin's. */
trait ManagesUsers
{
    /** @param Company|null $shown the company named on screen, for the super admin */
    private function usersPage(Request $request, UserService $users, Company $company, string $baseUrl, ?Company $shown = null): Response
    {
        return Inertia::render('Users/Index', [
            'users' => $users->list(
                $company,
                search: $request->query('search'),
                role: $request->query('role'),
                status: $request->query('status'),
            ),
            'filters'         => $request->only('search', 'role', 'status'),
            'roles'           => array_column(UserRole::companyRoles(), 'value'),
            'assignableRoles' => array_column($request->user()->role->assignableRoles(), 'value'),
            'canManageAdmins' => $request->user()->isSuperAdmin(),
            'company'         => $shown?->only('id', 'name'),
            'baseUrl'         => $baseUrl,
        ]);
    }

    private function addUser(UserRequest $request, UserService $users, Company $company): RedirectResponse
    {
        $users->create($company, $request->validated());

        return back()->with('success', __('app.users.created'));
    }

    /** Run a change and report it, or why it was refused. */
    private function changeUser(Closure $change, string $message): RedirectResponse
    {
        try {
            $change();
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __("app.users.{$message}"));
    }
}
