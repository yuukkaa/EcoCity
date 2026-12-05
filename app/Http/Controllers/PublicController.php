<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Area;
use App\Models\Event;
use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function __construct(private readonly StatsService $statsService) {}

    public function home(Request $request): View
    {
        $openEvents = Event::query()
            ->with('area')
            ->withSum(['registrations as occupied_seats' => function ($q): void {
                $q->where('status', RegistrationStatus::Confirmed->value);
            }], 'team_size')
            ->where('status', EventStatus::RegistrationOpen->value)
            ->orderBy('starts_at')
            ->limit(3)
            ->get();

        $events = $openEvents;
        if ($events->count() < 3) {
            $needed = 3 - $events->count();
            $closedEvents = Event::query()
                ->with('area')
                ->withSum(['registrations as occupied_seats' => function ($q): void {
                    $q->where('status', RegistrationStatus::Confirmed->value);
                }], 'team_size')
                ->where('status', EventStatus::RegistrationClosed->value)
                ->where('starts_at', '>', now())
                ->orderBy('starts_at')
                ->limit($needed)
                ->get();

            $events = $events->concat($closedEvents);
        }

        $user = $request->user();
        $userTeam = null;
        $nearestTeamEvent = null;

        if ($user !== null && ! $user->isAdmin()) {
            $membership = $user->activeMembership()->with('team')->first();
            if ($membership !== null && $membership->team !== null) {
                $userTeam = $membership->team;
                $nearestTeamEvent = Event::query()
                    ->whereHas('registrations', function ($q) use ($userTeam): void {
                        $q->where('team_id', $userTeam->id)
                            ->whereIn('status', [
                                RegistrationStatus::Confirmed->value,
                                RegistrationStatus::Waitlisted->value,
                            ]);
                    })
                    ->where('starts_at', '>', now())
                    ->whereIn('status', [
                        EventStatus::RegistrationOpen->value,
                        EventStatus::RegistrationClosed->value,
                    ])
                    ->orderBy('starts_at')
                    ->first();
            }
        }

        return view('public.home', [
            'upcomingEvents' => $events,
            'stats' => $this->statsService->getPublicStats(),
            'userTeam' => $userTeam,
            'nearestTeamEvent' => $nearestTeamEvent,
        ]);
    }

    public function about(): View
    {
        $areas = Area::query()
            ->withCount(['events' => function ($q): void {
                $q->where('status', '!=', EventStatus::Draft->value);
            }])
            ->orderBy('sort_order')
            ->get();

        return view('public.about', [
            'areas' => $areas,
            'stats' => $this->statsService->getPublicStats(),
        ]);
    }
}
