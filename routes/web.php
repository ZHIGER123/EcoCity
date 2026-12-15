<?php

use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\EventAttendanceController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\EventRegistrationController;
use App\Http\Controllers\Admin\EventStatusController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VolunteerApplicationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventRegistrationController as TeamRegistrationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvitePageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamInviteController;
use App\Http\Controllers\TeamJoinRequestController;
use App\Http\Controllers\TeamMembershipController;
use App\Http\Controllers\VolunteerController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// --- Модуль A. Публичный сайт (п. 4) ---

Route::get('/about', [HomeController::class, 'about'])->name('about');

Route::get('/volunteer', [VolunteerController::class, 'show'])->name('volunteer.show');
Route::post('/volunteer', [VolunteerController::class, 'submit'])->name('volunteer.submit');
Route::get('/volunteer/thanks', [VolunteerController::class, 'thanks'])->name('volunteer.thanks');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

Route::get('/robots.txt', fn () => response()
    ->view('pages.robots')
    ->header('Content-Type', 'text/plain; charset=UTF-8'))
    ->name('robots');

// --- Модуль B. Учётные записи (п. 5) ---

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');

    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

// Выход — только POST; GET на /logout возвращает 405 (п. 3.2).
Route::post('/logout', [LogoutController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'not-blocked', 'password-changed'])->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/profile/password', [ProfileController::class, 'passwordForm'])->name('profile.password');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
});

// --- Модуль C. Команды, заявки, приглашения (п. 6) ---

Route::middleware(['auth', 'not-blocked', 'password-changed'])->group(function (): void {
    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/new', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams/new', [TeamController::class, 'store'])->name('teams.store');

    Route::get('/teams/{team}', [TeamController::class, 'show'])->name('teams.show');

    // Только капитан (TeamPolicy::update).
    Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])->name('teams.edit');
    Route::post('/teams/{team}/edit', [TeamController::class, 'update'])->name('teams.update');

    // Заявки на вступление.
    Route::post('/teams/{team}/join-requests', [TeamJoinRequestController::class, 'store'])->name('teams.join-requests.store');
    Route::post('/join-requests/{join_request}/withdraw', [TeamJoinRequestController::class, 'withdraw'])->name('join-requests.withdraw');
    Route::post('/join-requests/{join_request}/approve', [TeamJoinRequestController::class, 'approve'])->name('join-requests.approve');
    Route::post('/join-requests/{join_request}/reject', [TeamJoinRequestController::class, 'reject'])->name('join-requests.reject');

    // Членство: выход, исключение, передача капитанства.
    Route::post('/teams/{team}/leave', [TeamMembershipController::class, 'leave'])->name('teams.leave');
    Route::post('/teams/{team}/members/{member}/remove', [TeamMembershipController::class, 'remove'])->name('teams.members.remove');
    Route::post('/teams/{team}/transfer-captaincy', [TeamMembershipController::class, 'transferCaptaincy'])->name('teams.transfer-captaincy');

    // Приглашения.
    Route::get('/teams/{team}/invites', [TeamInviteController::class, 'index'])->name('teams.invites.index');
    Route::post('/teams/{team}/invites', [TeamInviteController::class, 'store'])->name('teams.invites.store');
    Route::post('/invites/{invite}/revoke', [TeamInviteController::class, 'revoke'])->name('invites.revoke');
});

// Страница приглашения доступна гостю: после входа/регистрации
// пользователь возвращается сюда и подтверждает вступление POST-запросом.
Route::get('/invite/{token}', [InvitePageController::class, 'show'])->name('invite.show');
Route::post('/invite/{token}/join', [InvitePageController::class, 'join'])
    ->middleware(['auth', 'not-blocked', 'password-changed'])
    ->name('invite.join');

// --- Модуль D. Мероприятия (п. 7) ---

// Список и страница мероприятия открыты гостям (п. 7.3, 7.4);
// черновики видит только администратор — 404 через EventPolicy::view.
// /events/new объявлена ниже до {event}-маршрута — порядок важен.
Route::get('/events', [EventController::class, 'index'])->name('events.index');

// Создание и редактирование — только администратор (п. 7.6);
// запрет гостям и волонтёрам — 403 через EventPolicy.
Route::middleware(['auth', 'not-blocked', 'password-changed'])->group(function (): void {
    Route::get('/events/new', [AdminEventController::class, 'create'])->name('events.create');
    Route::post('/events/new', [AdminEventController::class, 'store'])->name('events.store');

    Route::get('/events/{event}/edit', [AdminEventController::class, 'edit'])->name('events.edit');
    Route::post('/events/{event}/edit', [AdminEventController::class, 'update'])->name('events.update');

    // Удаление — только из статуса «Черновик» (п. 7.5); POST, чтобы работать без JavaScript.
    Route::post('/events/{event}/delete', [AdminEventController::class, 'destroy'])->name('events.destroy');

    // Смена статуса, исключение команды и отметка присутствия — только администратор.
    Route::post('/events/{event}/status', [EventStatusController::class, 'changeStatus'])->name('events.status');
    Route::post('/events/{event}/registrations/{registration}/exclude', [EventRegistrationController::class, 'exclude'])
        ->name('events.registrations.exclude');
    Route::post('/events/{event}/attendance', [EventAttendanceController::class, 'store'])->name('events.attendance');
});

// --- Модуль E. Регистрации команд (п. 8) ---

Route::middleware(['auth', 'not-blocked', 'password-changed'])->group(function (): void {
    // Только капитан команды (EventPolicy::register / cancelRegistration).
    Route::post('/events/{event}/registrations', [TeamRegistrationController::class, 'store'])
        ->name('events.registrations.store');
    Route::post('/events/{event}/waitlist', [TeamRegistrationController::class, 'joinWaitlist'])
        ->name('events.waitlist.join');
    Route::post('/events/{event}/registrations/{registration}/cancel', [TeamRegistrationController::class, 'cancel'])
        ->name('events.registrations.cancel');
});

// Страница мероприятия — после /events/new, чтобы «new» не попало в {event}.
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');

// --- Модуль F. Уведомления (п. 9.1) ---

Route::middleware(['auth', 'not-blocked', 'password-changed'])->group(function (): void {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->name('notifications.mark-all');
});

// --- Модуль B. Администрирование (п. 5.4, 5.5) ---

Route::middleware(['auth', 'not-blocked', 'password-changed', 'can:administer,App\Models\User'])
    ->group(function (): void {
        Route::get('/applications', [VolunteerApplicationController::class, 'index'])->name('admin.applications.index');
        Route::post('/applications/{application}/approve', [VolunteerApplicationController::class, 'approve'])->name('admin.applications.approve');
        Route::post('/applications/{application}/reject', [VolunteerApplicationController::class, 'reject'])->name('admin.applications.reject');

        Route::get('/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::get('/users/export.csv', [UserController::class, 'export'])->name('admin.users.export');
        Route::post('/users/{user}/block', [UserController::class, 'block'])->name('admin.users.block');
        Route::post('/users/{user}/unblock', [UserController::class, 'unblock'])->name('admin.users.unblock');

        // Журнал аудита — только чтение (п. 9.3).
        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');

        // --- Модуль G. Отчёты и экспорт (п. 10) ---

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

        // Порядок важен: маршрут с суффиксом .csv до маршрута со страницей мероприятия.
        Route::get('/reports/events/{event}.csv', [ReportController::class, 'eventCsv'])->name('reports.event.csv');
        Route::get('/reports/events/{event}', [ReportController::class, 'event'])->name('reports.event');
    });
