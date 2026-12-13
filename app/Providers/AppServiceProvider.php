<?php

namespace App\Providers;

use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('admin', fn (User $user): bool => $user->isAdmin());

        Gate::define(
            'view-task',
            fn (User $user, Task $task): bool => $user->isAdmin() || $task->user_id === $user->getKey(),
        );

        Gate::define(
            'manage-task',
            fn (User $user, Task $task): bool => $user->isAdmin() || $task->user_id === $user->getKey(),
        );
    }
}
