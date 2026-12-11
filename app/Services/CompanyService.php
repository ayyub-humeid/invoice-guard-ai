<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Company;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CompanyService
{
    public function __construct(
        private readonly UserService $users,
    ) {}

    /** Each company with its user counts; never any of its business data. */
    public function list(?string $search = null, int $perPage = 20): LengthAwarePaginator
    {
        return Company::query()
            ->when($search, fn ($query, $search) => $query->where('name', 'ILIKE', "%{$search}%"))
            ->withCount([
                'users',
                'users as admins_count' => fn ($q) => $q->where('role', UserRole::Admin)->whereNull('deactivated_at'),
            ])
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** A company is never created without someone who can sign in to it. */
    public function create(string $name, array $admin): Company
    {
        return DB::transaction(function () use ($name, $admin): Company {
            $company = Company::create(['name' => $name]);
            $this->users->create($company, [...$admin, 'role' => UserRole::Admin]);

            return $company;
        });
    }
}
