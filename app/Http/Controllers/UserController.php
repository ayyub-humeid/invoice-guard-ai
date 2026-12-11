<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\UserService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(
        private readonly UserService $users,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Users/Index', [
            'users' => $this->users->list(
                search: $request->query('search'),
                role: $request->query('role'),
                status: $request->query('status'),
            ),
            'filters' => $request->only('search', 'role', 'status'),
            'roles'   => array_column(UserRole::cases(), 'value'),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->users->create($request->user(), $request->validated());

        return back()->with('success', __('app.users.created'));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        try {
            $this->users->update($request->user(), $user, $request->validated());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('app.users.updated'));
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        try {
            $this->users->deactivate($request->user(), $user);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('app.users.deactivated'));
    }

    public function activate(User $user): RedirectResponse
    {
        $this->users->activate($user);

        return back()->with('success', __('app.users.activated'));
    }
}
