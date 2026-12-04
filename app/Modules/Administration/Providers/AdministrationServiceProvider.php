<?php

namespace App\Modules\Administration\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use App\Modules\Administration\Models\Group;
use App\Modules\Administration\Models\Permission;
use App\Modules\Administration\Models\Setting;
use App\Modules\Administration\Policies\GroupPolicy;
use App\Modules\Administration\Policies\PermissionPolicy;
use App\Modules\Administration\Policies\SettingPolicy;
use App\Modules\Administration\Policies\UserPolicy;

class AdministrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/administration.php', 'administration');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__ . '/../Routes/api.php');

        $userModel = config('auth.providers.users.model');

        Gate::policy($userModel, UserPolicy::class);
        Gate::policy(Group::class, GroupPolicy::class);
        Gate::policy(Permission::class, PermissionPolicy::class);
        Gate::policy(Setting::class, SettingPolicy::class);

        // Le Super Admin configuré possède tous les droits de l'application.
        Gate::before(function ($user) {
            $superAdminId = config('administration.super_admin_id');

            if ($superAdminId !== null && (string) $user->getKey() === (string) $superAdminId) {
                return true;
            }

            return null;
        });
    }
}
