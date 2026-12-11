<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesUsers;
use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/** A company admin managing their own employees. */
class UserController extends Controller
{
    use ManagesUsers;

    public function __construct(
        private readonly UserService $users,
    ) {}

    public function index(Request $request): Response
    {
        return $this->usersPage($request, $this->users, $request->user()->company, '/users');
    }

    public function store(UserRequest $request): RedirectResponse
    {
        return $this->addUser($request, $this->users, $request->user()->company);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        return $this->changeUser(fn () => $this->users->update($request->user(), $user, $request->validated()), 'updated');
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        return $this->changeUser(fn () => $this->users->deactivate($request->user(), $user), 'deactivated');
    }

    public function activate(Request $request, User $user): RedirectResponse
    {
        return $this->changeUser(fn () => $this->users->activate($request->user(), $user), 'activated');
    }
}
