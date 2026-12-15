<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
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
        Paginator::defaultView('pagination.default');

        // Счётчик непрочитанных уведомлений в шапке (п. 9.1): один запрос
        // на страницу для авторизованного пользователя.
        View::composer('layouts.app', function (\Illuminate\View\View $view): void {
            $user = auth()->user();

            $view->with('unreadNotifications', $user === null
                ? 0
                : $user->unreadNotifications()->count());
        });
    }
}
