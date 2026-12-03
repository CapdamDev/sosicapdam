<?php

namespace App\Providers;

use App\Policies\RolePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // App\Models\* policies are auto-discovered; Spatie's Role lives outside App\Models.
        Gate::policy(Role::class, RolePolicy::class);
    }
}
