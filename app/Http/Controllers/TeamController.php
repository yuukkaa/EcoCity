<?php

namespace App\Http\Controllers;

use App\Enums\JoinRequestStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Requests\Team\RejectJoinRequest;
use App\Http\Requests\Team\StoreTeamRequest;
use App\Http\Requests\Team\TransferCaptaincyRequest;
use App\Http\Requests\Team\UpdateTeamRequest;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Services\AuditService;
use App\Services\TeamMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function __construct(
        private readonly TeamMembershipService $membershipService,
        private readonly AuditService $auditService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $maxTeamSize = (int) config('ecocity.max_team_size', 10);

        $search = trim((string) $request->query('q', ''));
        $hasSpots = $request->boolean('has_spots');
        $showDisbanded = $isAdmin && $request->boolean('show_disbanded');
        $sort = (string) $request->query('sort', 'name');
        $dir = strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $query = Team::query()
            ->with('captainMembership.user')
            ->withCount([
                'activeMembers',
                'registrations as confirmed_events_count' => function ($q): void {
                    $q->where('status', RegistrationStatus::Confirmed->value);
                },
            ]);

        if (! $showDisbanded) {
            $query->where('is_disbanded', false);
        }

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($hasSpots) {
            $query->where('is_disbanded', false)
                ->having('active_members_count', '<', $maxTeamSize);
        }

        if ($sort === 'members') {
            $query->orderBy('active_members_count', $dir)->orderBy('name');
        } else {
            $query->orderBy('name', $dir);
        }

        $teams = $query->paginate(12)->withQueryString();
        $canCreateTeam = $user->can('create', Team::class);

        return view('teams.index', [
            'teams' => $teams,
            'maxTeamSize' => $maxTeamSize,
            'search' => $search,
            'hasSpots' => $hasSpots,
            'showDisbanded' => $showDisbanded,
            'sort' => $sort,
            'dir' => $dir,
            'canCreateTeam' => $canCreateTeam,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Team::class);

        return view('teams.create');
    }

    public function store(StoreTeamRequest $request): RedirectResponse
    {
        $this->authorize('create', Team::class);

        try {
            $team = $this->membershipService->createTeam(
                $request->user(),
                $request->validated('name'),
                $request->validated('description')
            );
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $team)
            ->with('success', "Команда «{$team->name}» успешно создана.");
    }

    public function show(Request $request, Team $team): View
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $team->load([
            'captainMembership.user',
            'activeMembers.user',
        ]);

        $isCaptain = ! $isAdmin && $user->isCaptainOf($team);
        $isMember = ! $isAdmin && $team->activeMembers->contains('user_id', $user->id);
        $hasAnyTeam = ! $isAdmin && $user->activeMembership()->exists();

        $registrationsQuery = $team->registrations()->with('event.area')->orderByDesc('created_at');
        if (! $isAdmin) {
            $registrationsQuery->whereIn('status', [
                RegistrationStatus::Confirmed->value,
                RegistrationStatus::Waitlisted->value,
            ]);
        }
        $registrations = $registrationsQuery->get();

        $pendingJoinRequests = collect();
        $invites = collect();
        if ($isCaptain) {
            $pendingJoinRequests = $team->joinRequests()
                ->with('user')
                ->where('status', JoinRequestStatus::Pending->value)
                ->orderBy('created_at')
                ->get();

            $invites = $team->invites()
                ->orderByDesc('created_at')
                ->get();
        }

        $userPendingRequest = null;
        if (! $isAdmin && ! $hasAnyTeam) {
            $userPendingRequest = $team->joinRequests()
                ->where('user_id', $user->id)
                ->where('status', JoinRequestStatus::Pending->value)
                ->first();
        }

        $membershipHistory = collect();
        if ($isAdmin) {
            $membershipHistory = $team->members()
                ->with('user')
                ->orderByDesc('joined_at')
                ->get();
        }

        return view('teams.show', [
            'team' => $team,
            'isAdmin' => $isAdmin,
            'isCaptain' => $isCaptain,
            'isMember' => $isMember,
            'hasAnyTeam' => $hasAnyTeam,
            'registrations' => $registrations,
            'pendingJoinRequests' => $pendingJoinRequests,
            'invites' => $invites,
            'userPendingRequest' => $userPendingRequest,
            'membershipHistory' => $membershipHistory,
            'maxTeamSize' => (int) config('ecocity.max_team_size', 10),
        ]);
    }

    public function edit(Team $team): View
    {
        $this->authorize('update', $team);

        return view('teams.edit', ['team' => $team]);
    }

    public function update(UpdateTeamRequest $request, Team $team): RedirectResponse
    {
        $this->authorize('update', $team);

        $old = ['name' => $team->name, 'description' => $team->description];
        $team->fill($request->validated());
        $team->save();

        $this->auditService->log('team_updated', 'Team', $team->id, $old, [
            'name' => $team->name,
            'description' => $team->description,
        ], $request->user());

        return redirect()->route('teams.show', $team)
            ->with('success', 'Информация о команде обновлена.');
    }

    public function requestJoin(Request $request, Team $team): RedirectResponse
    {
        try {
            $this->membershipService->submitJoinRequest($request->user(), $team);
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Заявка на вступление в команду «{$team->name}» отправлена.");
    }

    public function withdrawRequest(Request $request, TeamJoinRequest $joinRequest): RedirectResponse
    {
        try {
            $this->membershipService->withdrawJoinRequest($request->user(), $joinRequest);
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Заявка отозвана.');
    }

    public function approveRequest(Request $request, TeamJoinRequest $joinRequest): RedirectResponse
    {
        $this->authorize('manage', $joinRequest->team);

        try {
            $this->membershipService->approveJoinRequest($request->user(), $joinRequest);
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Заявка одобрена, участник принят в команду.');
    }

    public function rejectRequest(RejectJoinRequest $request, TeamJoinRequest $joinRequest): RedirectResponse
    {
        $this->authorize('manage', $joinRequest->team);

        try {
            $this->membershipService->rejectJoinRequest(
                $request->user(),
                $joinRequest,
                $request->validated('comment')
            );
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Заявка отклонена.');
    }

    public function kickMember(Request $request, Team $team, User $member): RedirectResponse
    {
        $this->authorize('manage', $team);

        try {
            $this->membershipService->kickMember($request->user(), $team, $member);
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Участник {$member->name} исключён из команды.");
    }

    public function leave(Request $request, Team $team): RedirectResponse
    {
        try {
            $this->membershipService->leaveTeam($request->user(), $team);
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('teams.index')
            ->with('success', $team->fresh()->is_disbanded
                ? "Вы покинули команду «{$team->name}», команда расформирована."
                : "Вы покинули команду «{$team->name}».");
    }

    public function transferCaptaincy(TransferCaptaincyRequest $request, Team $team): RedirectResponse
    {
        $this->authorize('manage', $team);

        $newCaptain = User::findOrFail($request->validated('new_captain_id'));

        try {
            $this->membershipService->transferCaptaincy($request->user(), $team, $newCaptain);
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Права капитана переданы участнику {$newCaptain->name}.");
    }
}
