<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * Employees of the acting admin's company. User has no global scope, so the
 * list starts from inCurrentCompany().
 */
class UserService
{
    public const STATUS_ACTIVE      = 'active';
    public const STATUS_DEACTIVATED = 'deactivated';

    public function list(?string $search = null, ?string $role = null, ?string $status = null, int $perPage = 20): LengthAwarePaginator
    {
        return User::query()
            ->inCurrentCompany()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'ILIKE', "%{$search}%")
                      ->orWhere('email', 'ILIKE', "%{$search}%");
                });
            })
            ->when(UserRole::tryFrom((string) $role), fn ($query, UserRole $role) => $query->where('role', $role))
            ->when($status === self::STATUS_ACTIVE, fn ($query) => $query->whereNull('deactivated_at'))
            ->when($status === self::STATUS_DEACTIVATED, fn ($query) => $query->whereNotNull('deactivated_at'))
            ->orderBy('name')
            ->paginate($perPage, ['id', 'name', 'email', 'role', 'deactivated_at'])
            ->withQueryString();
    }

    public function create(User $actor, array $data): User
    {
        // Through the relation, so company_id comes from the admin and never from input.
        return $actor->company->users()->create([
            ...$data,
            'email' => Str::lower($data['email']),
        ]);
    }

    /** @throws DomainException if an admin tries to take away their own admin role */
    public function update(User $actor, User $user, array $data): void
    {
        $role = UserRole::from($data['role']);

        if ($actor->is($user) && $role !== $user->role) {
            throw new DomainException(__('app.errors.user_own_role'));
        }

        $user->fill([
            'name'  => $data['name'],
            'email' => Str::lower($data['email']),
            'role'  => $role,
        ]);

        // A changed email must not stay reachable through the old Google account.
        if ($user->isDirty('email')) {
            $user->forceFill(['google_id' => null]);
        }

        if (! empty($data['password'])) {
            $user->password = $data['password'];
            $user->setRememberToken(Str::random(60));
        }

        $user->save();
    }

    /**
     * Because nobody can deactivate or demote themselves, the company always
     * keeps at least the acting admin.
     *
     * @throws DomainException if an admin tries to deactivate themselves
     */
    public function deactivate(User $actor, User $user): void
    {
        if ($actor->is($user)) {
            throw new DomainException(__('app.errors.user_own_account'));
        }

        $user->forceFill([
            'deactivated_at' => now(),
            'remember_token' => Str::random(60),
        ])->save();
    }

    public function activate(User $user): void
    {
        $user->forceFill(['deactivated_at' => null])->save();
    }
}
