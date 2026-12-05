<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Requests\Event\ChangeEventStatusRequest;
use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Models\Area;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventService;
use App\Services\EventStatusService;
use App\Support\DateTimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class EventController extends Controller
{
    public function __construct(
        private readonly EventService $eventService,
        private readonly EventStatusService $statusService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user?->isAdmin() ?? false;

        $areaId = $request->query('area_id');
        $status = (string) $request->query('status', '');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');
        $search = trim((string) $request->query('q', ''));
        $onlyAvailable = $request->boolean('only_available');
        $sort = (string) $request->query('sort', 'date');

        $query = Event::query()
            ->with('area')
            ->withSum(['registrations as occupied_seats' => function ($q): void {
                $q->where('status', RegistrationStatus::Confirmed->value);
            }], 'team_size');

        if (! $isAdmin) {
            $query->where('status', '!=', EventStatus::Draft->value);
        }

        if (filled($areaId)) {
            $query->where('area_id', (int) $areaId);
        }

        if ($status !== '' && in_array($status, array_column(EventStatus::cases(), 'value'), true)) {
            if ($isAdmin || $status !== EventStatus::Draft->value) {
                $query->where('status', $status);
            }
        }

        if ($dateFrom !== '') {
            try {
                $fromUtc = Carbon::parse($dateFrom, DateTimeHelper::DISPLAY_TZ)->startOfDay()->utc();
                $query->where('starts_at', '>=', $fromUtc);
            } catch (\Throwable) {
            }
        }

        if ($dateTo !== '') {
            try {
                $toUtc = Carbon::parse($dateTo, DateTimeHelper::DISPLAY_TZ)->endOfDay()->utc();
                $query->where('starts_at', '<=', $toUtc);
            } catch (\Throwable) {
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($onlyAvailable) {
            $query->whereRaw(
                'max_participants > COALESCE((SELECT SUM(team_size) FROM event_registrations WHERE event_registrations.event_id = events.id AND event_registrations.status = ?), 0)',
                [RegistrationStatus::Confirmed->value]
            );
        }

        if ($sort === 'available_seats') {
            $query->orderByRaw('(max_participants - COALESCE(occupied_seats, 0)) DESC')
                ->orderBy('starts_at');
        } else {
            $query->orderByRaw('(starts_at >= UTC_TIMESTAMP()) DESC')
                ->orderByRaw('CASE WHEN starts_at >= UTC_TIMESTAMP() THEN UNIX_TIMESTAMP(starts_at) ELSE -UNIX_TIMESTAMP(starts_at) END ASC');
        }

        $events = $query->paginate(9)->withQueryString();

        $captainTeam = null;
        $captainRegistrations = collect();
        if ($user !== null && ! $isAdmin) {
            $membership = $user->activeMembership()->with('team')->first();
            if ($membership !== null && $membership->is_captain && $membership->team !== null) {
                $captainTeam = $membership->team;
                $eventIds = $events->pluck('id')->all();
                if ($eventIds !== []) {
                    $captainRegistrations = EventRegistration::where('team_id', $captainTeam->id)
                        ->whereIn('event_id', $eventIds)
                        ->whereIn('status', [
                            RegistrationStatus::Confirmed->value,
                            RegistrationStatus::Waitlisted->value,
                        ])
                        ->get()
                        ->keyBy('event_id');
                }
            }
        }

        $areas = Area::orderBy('sort_order')->get();
        $canonicalParams = array_filter(
            $request->query(),
            fn (mixed $value): bool => $value !== null && $value !== ''
        );
        if (isset($canonicalParams['page']) && (int) $canonicalParams['page'] <= 1) {
            unset($canonicalParams['page']);
        }
        $canonicalUrl = route('events.index', $canonicalParams);

        return view('events.index', [
            'events' => $events,
            'areas' => $areas,
            'statuses' => EventStatus::cases(),
            'isAdmin' => $isAdmin,
            'captainRegistrations' => $captainRegistrations,
            'canonicalUrl' => $canonicalUrl,
            'filters' => [
                'area_id' => $areaId,
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'q' => $search,
                'only_available' => $onlyAvailable,
                'sort' => $sort,
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Event::class);

        return view('events.create', [
            'areas' => Area::orderBy('sort_order')->get(),
            'minTeamSize' => (int) config('ecocity.min_team_size', 2),
        ]);
    }

    public function store(StoreEventRequest $request): RedirectResponse
    {
        $this->authorize('create', Event::class);

        try {
            $event = $this->eventService->create(
                $request->user(),
                $request->validated(),
                $request->file('image')
            );
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', $event)
            ->with('success', "Мероприятие «{$event->title}» создано в статусе «Черновик».");
    }

    public function show(Request $request, Event $event): View
    {
        $user = $request->user();
        $isAdmin = $user?->isAdmin() ?? false;

        if ($event->status === EventStatus::Draft && ! $isAdmin) {
            abort(404);
        }

        $event->load([
            'area',
            'confirmedRegistrations.team',
        ]);

        $waitlistCount = $event->waitlistedRegistrations()->count();

        $userMembership = null;
        $teamRegistration = null;
        $waitlistPosition = null;
        $userInSnapshot = false;

        if ($user !== null && ! $isAdmin) {
            $userMembership = $user->activeMembership()->with('team')->first();
            if ($userMembership !== null && $userMembership->team !== null) {
                $teamRegistration = EventRegistration::where('event_id', $event->id)
                    ->where('team_id', $userMembership->team_id)
                    ->whereIn('status', [
                        RegistrationStatus::Confirmed->value,
                        RegistrationStatus::Waitlisted->value,
                    ])
                    ->first();

                if ($teamRegistration !== null && $teamRegistration->status === RegistrationStatus::Waitlisted) {
                    $waitlistPosition = $event->waitlistedRegistrations()
                        ->where(function ($q) use ($teamRegistration): void {
                            $q->where('waitlisted_at', '<', $teamRegistration->waitlisted_at)
                                ->orWhere(function ($q2) use ($teamRegistration): void {
                                    $q2->where('waitlisted_at', $teamRegistration->waitlisted_at)
                                        ->where('id', '<=', $teamRegistration->id);
                                });
                        })
                        ->count();
                }

                if ($teamRegistration !== null && $teamRegistration->status === RegistrationStatus::Confirmed) {
                    $userInSnapshot = $teamRegistration->participants()
                        ->where('user_id', $user->id)
                        ->exists();
                }
            }
        }

        $allRegistrations = collect();
        $statusHistories = collect();
        $canEditAttendance = false;

        if ($isAdmin) {
            $allRegistrations = $event->registrations()
                ->with(['team', 'participants.user'])
                ->orderBy('created_at')
                ->get();

            $statusHistories = $event->statusHistories()->with('user')->get();
            $canEditAttendance = $event->status === EventStatus::Completed
                && now()->lte($event->ends_at->copy()->addDays(7));
        }

        return view('events.show', [
            'event' => $event,
            'isAdmin' => $isAdmin,
            'waitlistCount' => $waitlistCount,
            'userMembership' => $userMembership,
            'teamRegistration' => $teamRegistration,
            'waitlistPosition' => $waitlistPosition,
            'userInSnapshot' => $userInSnapshot,
            'allRegistrations' => $allRegistrations,
            'statusHistories' => $statusHistories,
            'canEditAttendance' => $canEditAttendance,
        ]);
    }

    public function edit(Event $event): View
    {
        $this->authorize('update', $event);

        return view('events.edit', [
            'event' => $event,
            'areas' => Area::orderBy('sort_order')->get(),
            'minTeamSize' => (int) config('ecocity.min_team_size', 2),
        ]);
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $this->authorize('update', $event);

        try {
            $this->eventService->update(
                $event,
                $request->user(),
                $request->validated(),
                $request->file('image'),
                $request->boolean('remove_image')
            );
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', $event)
            ->with('success', 'Изменения мероприятия сохранены.');
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        try {
            $this->eventService->delete($event, $request->user());
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('events.index')
            ->with('success', 'Черновик мероприятия удалён.');
    }

    public function changeStatus(ChangeEventStatusRequest $request, Event $event): RedirectResponse
    {
        $this->authorize('changeStatus', $event);

        $target = EventStatus::from($request->validated('status'));

        try {
            $this->statusService->transition(
                $event,
                $target,
                $request->user(),
                $request->validated('comment'),
                $request->validated('cancellation_reason')
            );
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', $event)
            ->with('success', "Статус мероприятия изменён на «{$target->label()}».");
    }
}
