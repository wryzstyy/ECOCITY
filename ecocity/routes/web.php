<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\UserAdminController;
use App\Http\Controllers\VolunteerApplicationAdminController;
use App\Http\Controllers\VolunteerController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/about', [PublicSiteController::class, 'about'])->name('about');
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::middleware(['auth', 'admin'])->group(function (): void {
    Route::get('/events/new', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
    Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');
    Route::post('/events/{event}/status', [EventController::class, 'changeStatus'])->name('events.status');
    Route::post('/events/{event}/registrations/{registration}/exclude', [EventRegistrationController::class, 'exclude'])->name('events.registrations.exclude');
    Route::post('/events/{event}/attendance', [EventRegistrationController::class, 'saveAttendance'])->name('events.attendance');
});
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
Route::middleware('auth')->group(function (): void {
    Route::post('/events/{event}/registrations', [EventRegistrationController::class, 'store'])->name('events.registrations.store');
    Route::post('/events/{event}/registrations/cancel', [EventRegistrationController::class, 'cancel'])->name('events.registrations.cancel');
});
Route::get('/volunteer', [VolunteerController::class, 'index'])->name('volunteer.index');
Route::post('/volunteer', [VolunteerController::class, 'store'])->middleware('guest')->name('volunteer.store');
Route::get('/volunteer/thanks', [VolunteerController::class, 'thanks'])->name('volunteer.thanks');
Route::get('/invite/{token}', [InviteController::class, 'show'])->name('invites.show');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/password', [ProfileController::class, 'showPasswordForm'])->name('profile.password');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
    Route::post('/notifications/{notificationId}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/new', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->name('teams.show');
    Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])->name('teams.edit');
    Route::put('/teams/{team}', [TeamController::class, 'update'])->name('teams.update');
    Route::post('/teams/{team}/apply', [TeamController::class, 'apply'])->name('teams.apply');
    Route::post('/teams/{team}/requests/{joinRequest}/withdraw', [TeamController::class, 'withdrawRequest'])->name('teams.requests.withdraw');
    Route::post('/teams/{team}/requests/{joinRequest}/approve', [TeamController::class, 'approveRequest'])->name('teams.requests.approve');
    Route::post('/teams/{team}/requests/{joinRequest}/reject', [TeamController::class, 'rejectRequest'])->name('teams.requests.reject');
    Route::post('/teams/{team}/members/{member}/kick', [TeamController::class, 'kick'])->name('teams.kick');
    Route::post('/teams/{team}/leave', [TeamController::class, 'leave'])->name('teams.leave');
    Route::post('/teams/{team}/transfer-captaincy', [TeamController::class, 'transferCaptaincy'])->name('teams.transfer');
    Route::post('/teams/{team}/invites', [InviteController::class, 'store'])->name('teams.invites.store');
    Route::post('/teams/{team}/invites/{invitation}/revoke', [InviteController::class, 'revoke'])->name('teams.invites.revoke');
    Route::post('/invite/{token}/accept', [InviteController::class, 'accept'])->name('invites.accept');

    Route::middleware('admin')->group(function (): void {
        Route::get('/applications', [VolunteerApplicationAdminController::class, 'index'])->name('applications.index');
        Route::post('/applications/{application}/approve', [VolunteerApplicationAdminController::class, 'approve'])->name('applications.approve');
        Route::post('/applications/{application}/reject', [VolunteerApplicationAdminController::class, 'reject'])->name('applications.reject');

        Route::get('/users', [UserAdminController::class, 'index'])->name('users.index');
        Route::get('/users/export.csv', [UserAdminController::class, 'exportCsv'])->name('users.export');
        Route::post('/users/{user}/block', [UserAdminController::class, 'block'])->name('users.block');
        Route::post('/users/{user}/unblock', [UserAdminController::class, 'unblock'])->name('users.unblock');

        Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/events/{event}.csv', [ReportController::class, 'exportEventCsv'])->name('reports.events.csv');
        Route::get('/reports/events/{event}', [ReportController::class, 'showEvent'])->name('reports.events.show');
    });
});
