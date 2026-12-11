<?php

namespace App\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class CompanyScope implements Scope
{
    /** Fails closed: with no company in context, nothing is visible. */
    public function apply(Builder $builder, Model $model): void
    {
        $companyId = CompanyContext::id();

        $companyId === null
            ? $builder->whereRaw('1 = 0')
            : $builder->where($model->qualifyColumn('company_id'), $companyId);
    }
}
