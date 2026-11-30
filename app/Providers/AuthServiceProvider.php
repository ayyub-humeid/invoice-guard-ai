<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('approve-lines', fn(User $user) => $user->role?->canApprove() ?? false);
        Gate::define('receive-goods', fn(User $user) => $user->role?->canReceive() ?? false);
        Gate::define('confirm-match', fn(User $user) => $user->role?->canConfirmMatch() ?? false);
        Gate::define('delete-invoices', fn(User $user) => $user->role?->canDeleteInvoices() ?? false);
    }
}