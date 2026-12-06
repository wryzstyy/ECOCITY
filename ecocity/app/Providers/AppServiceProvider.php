<?php

namespace App\Providers;

use App\Enums\VolunteerApplicationStatus;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('components.pagination');
        Paginator::defaultSimpleView('components.pagination');

        Gate::define('admin', fn (User $user): bool => $user->isAdmin());

        View::composer(['layouts.app', 'errors.*'], function ($view): void {
            $user = Auth::user();
            $unreadNotificationsCount = 0;
            $pendingApplicationsCount = 0;
            $navTeam = null;

            if ($user instanceof User) {
                $unreadNotificationsCount = $user->unreadNotifications()->count();

                if ($user->isAdmin()) {
                    $pendingApplicationsCount = VolunteerApplication::query()
                        ->where('status', VolunteerApplicationStatus::Pending->value)
                        ->count();
                } else {
                    $navTeam = $user->activeMembership()->with('team')->first()?->team;
                }
            }

            $view->with([
                'navUser' => $user,
                'navTeam' => $navTeam,
                'unreadNotificationsCount' => $unreadNotificationsCount,
                'pendingApplicationsCount' => $pendingApplicationsCount,
            ]);
        });
    }
}
