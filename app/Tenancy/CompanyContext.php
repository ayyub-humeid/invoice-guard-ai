<?php

namespace App\Tenancy;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use LogicException;

/**
 * The company the current work belongs to.
 *
 * A signed-in user always wins. Without one (queue worker, console, seeder) the
 * value comes from Laravel's Context, which travels with queued jobs by itself.
 */
final class CompanyContext
{
    private const KEY = 'company_id';

    public static function id(): ?int
    {
        // hasUser() never triggers a lookup, so this is safe inside a query scope.
        return Auth::hasUser() ? Auth::user()->company_id : Context::getHidden(self::KEY);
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
