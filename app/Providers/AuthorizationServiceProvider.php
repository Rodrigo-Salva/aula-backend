<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/** Gates de rol. Las reglas por recurso viven en app/Policies. */
class AuthorizationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->role === 'admin');
        Gate::define('staff', fn (User $user) => $user->isStaff());
        Gate::define('academic', fn (User $user) => $user->isStaff() || $user->role === 'docente');
        Gate::define('family', fn (User $user) => $user->role === 'apoderado');
    }
}
