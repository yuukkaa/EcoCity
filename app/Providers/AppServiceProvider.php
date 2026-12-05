<?php

namespace App\Providers;

use App\Enums\VolunteerApplicationStatus;
use App\Models\Event;
use App\Models\Team;
use App\Models\VolunteerApplication;
use App\Policies\EventPolicy;
use App\Policies\TeamPolicy;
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
        Gate::policy(Team::class, TeamPolicy::class);
        Gate::policy(Event::class, EventPolicy::class);

        View::composer('layouts.app', function ($view): void {
            $user = Auth::user();
            $unreadNotificationsCount = 0;
            $pendingApplicationsCount = 0;
            $activeTeamId = null;

            if ($user !== null) {
                $unreadNotificationsCount = $user->unreadNotifications()->count();
                if ($user->isAdmin()) {
                    $pendingApplicationsCount = VolunteerApplication::where(
                        'status',
                        VolunteerApplicationStatus::Pending->value
                    )->count();
                } else {
                    $activeTeamId = $user->activeMembership()->value('team_id');
                }
            }

            $view->with([
                'headerUnreadNotificationsCount' => $unreadNotificationsCount,
                'headerPendingApplicationsCount' => $pendingApplicationsCount,
                'headerActiveTeamId' => $activeTeamId,
            ]);
        });
    }
}
