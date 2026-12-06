<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\UserAdminController;
use App\Http\Controllers\VolunteerApplicationAdminController;
use App\Http\Controllers\VolunteerController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/about', [PublicSiteController::class, 'about'])->name('about');
Route::get('/volunteer', [VolunteerController::class, 'index'])->name('volunteer.index');
Route::post('/volunteer', [VolunteerController::class, 'store'])->middleware('guest')->name('volunteer.store');
Route::get('/volunteer/thanks', [VolunteerController::class, 'thanks'])->name('volunteer.thanks');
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

    Route::middleware('admin')->group(function (): void {
        Route::get('/applications', [VolunteerApplicationAdminController::class, 'index'])->name('applications.index');
        Route::post('/applications/{application}/approve', [VolunteerApplicationAdminController::class, 'approve'])->name('applications.approve');
        Route::post('/applications/{application}/reject', [VolunteerApplicationAdminController::class, 'reject'])->name('applications.reject');

        Route::get('/users', [UserAdminController::class, 'index'])->name('users.index');
        Route::get('/users/export.csv', [UserAdminController::class, 'exportCsv'])->name('users.export');
        Route::post('/users/{user}/block', [UserAdminController::class, 'block'])->name('users.block');
        Route::post('/users/{user}/unblock', [UserAdminController::class, 'unblock'])->name('users.unblock');
    });
});
