<?php

namespace App\Tenancy;

use App\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Isolates a model per company. company_id is never mass assignable: it is
 * stamped from the context when the row is created.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function (Model $model): void {
            $model->company_id ??= CompanyContext::requireId();
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** Validation rules query the table directly, so they need the company filter too. */
    public static function existsRule(string $column = 'id'): Exists
    {
        return Rule::exists((new static)->getTable(), $column)->where('company_id', CompanyContext::id());
    }

    public static function uniqueRule(string $column): Unique
    {
        return Rule::unique((new static)->getTable(), $column)->where('company_id', CompanyContext::id());
    }
}
