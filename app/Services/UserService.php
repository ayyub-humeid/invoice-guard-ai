<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * The users of one company, managed by its admin or by the super admin.
 * User has no global scope, so every query starts from the company.
 */
class UserService
{
    public const STATUS_ACTIVE      = 'active';
    public const STATUS_DEACTIVATED = 'deactivated';

    public function list(Company $company, ?string $search = null, ?string $role = null, ?string $status = null, int $perPage = 20): LengthAwarePaginator
    {
        return $company->users()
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

    public function create(Company $company, array $data): User
    {
        // Through the relation, so company_id comes from the server and never from input.
        return $company->users()->create([
            ...$data,
            'email' => Str::lower($data['email']),
        ]);
    }

    /** @throws DomainException if the actor may not make this change */
    public function update(User $actor, User $user, array $data): void
    {
        $this->guardAdminAccount($actor, $user);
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

    /** @throws DomainException if the actor may not deactivate this account */
    public function deactivate(User $actor, User $user): void
    {
        if ($actor->is($user)) {
            throw new DomainException(__('app.errors.user_own_account'));
        }

        $this->guardAdminAccount($actor, $user);

        $user->forceFill([
            'deactivated_at' => now(),
            'remember_token' => Str::random(60),
        ])->save();
    }

    /** @throws DomainException if the actor may not reactivate this account */
    public function activate(User $actor, User $user): void
    {
        $this->guardAdminAccount($actor, $user);

        $user->forceFill(['deactivated_at' => null])->save();
    }

    /**
     * An admin cannot change another admin: not the password or role either,
     * since both would be a way around deactivation.
     */
    private function guardAdminAccount(User $actor, User $user): void
    {
        if ($user->role === UserRole::Admin && ! $actor->is($user) && ! $actor->isSuperAdmin()) {
            throw new DomainException(__('app.errors.user_admin_protected'));
        }
    }
}
