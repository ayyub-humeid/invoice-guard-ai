<?php

namespace App\Tenancy;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use LogicException;

/**
 * The company the current work belongs to.
 *
 * A signed-in user always wins: their own company, or for the super admin the
 * one they are viewing. Without a user (queue worker, console, seeder) the value
 * comes from Laravel's Context, which travels with queued jobs by itself.
 */
final class CompanyContext
{
    /** Session key: the company the super admin is viewing. */
    public const VIEWING = 'viewing_company_id';

    private const KEY = 'company_id';

    public static function id(): ?int
    {
        // hasUser() never triggers a lookup, so this is safe inside a query scope.
        if (! Auth::hasUser()) {
            return Context::getHidden(self::KEY);
        }

        $user = Auth::user();

        return $user->isSuperAdmin() ? session(self::VIEWING) : $user->company_id;
    }

    public static function requireId(): int
    {
        return self::id() ?? throw new LogicException('No company in context.');
    }

    public static function set(?int $companyId): void
    {
        Context::addHidden(self::KEY, $companyId);
    }

    /** Run console or queue work as one company, then restore the previous one. */
    public static function runFor(int $companyId, Closure $work): mixed
    {
        $previous = Context::getHidden(self::KEY);
        self::set($companyId);

        try {
            return $work();
        } finally {
            self::set($previous);
        }
    }
}
