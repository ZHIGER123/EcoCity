<?php

namespace App\Providers;

use App\Enums\UserRole;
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
        // Единственная привилегия админа: справочники, мероприятия, заявки, блокировки,
        // смена статусов. Проверка в каждом изменяющем контроллере (п. 2.3).
        Gate::define('admin', fn (User $user): bool => $user->isAdmin());

        // Действие волонтёра/капитана: незаблокированный пользователь не-админ.
        Gate::define('volunteer', fn (User $user): bool => $user->role === UserRole::Volunteer && ! $user->is_blocked);

        // Собственная пагинация без Tailwind-разметки (п. 2.2, 3.1).
        \Illuminate\Pagination\Paginator::defaultView('pagination.default');
    }
}
