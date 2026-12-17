<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('support.php');
    }

    public function boot(): void
    {
        Gate::define('admin', fn ($user) => $user->admin());
        Gate::define('member', fn ($user) => ! $user->admin());
        Gate::define('captain', fn ($user, $id) => $user->leads($id));
        Gate::define('self', fn ($user, $id) => $user->id === $id);
        Gate::define('visitor', fn (?User $user) => ! $user);
        Route::pattern('id', '[0-9]+');
        Paginator::defaultView('pages');
    }
}
