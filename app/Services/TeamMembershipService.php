<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\JoinRequestStatus;
use App\Enums\LeaveReason;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\EventRegistrationParticipant;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\TeamMember;
use App\Models\User;
use App\Notifications\EcoCityNotification;
use App\Support\DateTimeHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class TeamMembershipService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly WaitlistService $waitlistService
    ) {}

    public function createTeam(User $creator, string $name, ?string $description): Team
    {
        if ($creator->isAdmin()) {
            throw new BusinessRuleException(__('ecocity.admin_cannot_join_team'));
        }

        return DB::transaction(function () use ($creator, $name, $description): Team {
            $existingMembership = $creator->activeMembership()->with('team')->lockForUpdate()->first();
            if ($existingMembership !== null) {
                throw new BusinessRuleException(__('ecocity.already_in_team', [
                    'team' => $existingMembership->team->name,
                ]));
            }

            $normalized = Team::normalizeName($name);
            $duplicate = Team::where('is_disbanded', false)
                ->whereRaw('LOWER(REGEXP_REPLACE(TRIM(name), "[[:space:]]+", " ")) = ?', [$normalized])
                ->exists();
            if ($duplicate) {
                throw new BusinessRuleException('Команда с таким названием уже существует.');
            }

            $team = Team::create([
                'name' => trim(preg_replace('/\s+/u', ' ', $name)),
                'description' => $description,
            ]);

            TeamMember::create([
                'team_id' => $team->id,
                'user_id' => $creator->id,
                'is_captain' => true,
                'joined_at' => now(),
            ]);

            $this->cancelOtherPendingRequests($creator, $team->id);

            $this->auditService->log('team_created', 'Team', $team->id, null, [
                'name' => $team->name,
                'captain_id' => $creator->id,
            ], $creator);

            return $team;
        });
    }

    public function submitJoinRequest(User $user, Team $team): TeamJoinRequest
    {
        if ($user->isAdmin()) {
            throw new BusinessRuleException(__('ecocity.admin_cannot_join_team'));
        }

        if ($team->is_disbanded) {
            throw new BusinessRuleException('Команда расформирована.');
        }

        $activeMembership = $user->activeMembership()->with('team')->first();
        if ($activeMembership !== null) {
            throw new BusinessRuleException(__('ecocity.already_in_team', [
                'team' => $activeMembership->team->name,
            ]));
        }

        $maxTeamSize = (int) config('ecocity.max_team_size', 10);
        if ($team->activeMembers()->count() >= $maxTeamSize) {
            throw new BusinessRuleException(__('ecocity.team_full', [
                'team' => $team->name,
                'max' => $maxTeamSize,
            ]));
        }

        $pending = TeamJoinRequest::where('team_id', $team->id)
            ->where('user_id', $user->id)
            ->where('status', JoinRequestStatus::Pending->value)
            ->first();
        if ($pending !== null) {
            throw new BusinessRuleException(__('ecocity.pending_request_exists', ['team' => $team->name]));
        }

        $cooldownHours = (int) config('ecocity.reapply_cooldown_hours', 24);
        $lastRejected = TeamJoinRequest::where('team_id', $team->id)
            ->where('user_id', $user->id)
            ->where('status', JoinRequestStatus::Rejected->value)
            ->orderByDesc('reviewed_at')
            ->first();

        if ($lastRejected !== null && $lastRejected->reviewed_at !== null) {
            $allowAfter = $lastRejected->reviewed_at->copy()->addHours($cooldownHours);
            if ($allowAfter->isFuture()) {
                throw new BusinessRuleException(__('ecocity.reapply_cooldown', [
                    'team' => $team->name,
                    'datetime' => DateTimeHelper::format($allowAfter),
                ]));
            }
        }

        $request = TeamJoinRequest::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'status' => JoinRequestStatus::Pending,
        ]);

        $captain = $team->captainMembership()->with('user')->first()?->user;
        if ($captain !== null) {
            $captain->notify(new EcoCityNotification(
                'Новая заявка на вступление в команду',
                "Пользователь {$user->name} подал заявку в команду «{$team->name}».",
                route('teams.show', $team)
            ));
        }

        $this->auditService->log('join_request_submitted', 'TeamJoinRequest', $request->id, null, [
            'team_id' => $team->id,
            'user_id' => $user->id,
        ], $user);

        return $request;
    }

    public function withdrawJoinRequest(User $user, TeamJoinRequest $joinRequest): void
    {
        if ($joinRequest->user_id !== $user->id) {
            abort(403);
        }

        if ($joinRequest->status !== JoinRequestStatus::Pending) {
            throw new BusinessRuleException('Заявку уже нельзя отозвать.');
        }

        $joinRequest->status = JoinRequestStatus::Withdrawn;
        $joinRequest->reviewed_at = now();
        $joinRequest->save();

        $this->auditService->log('join_request_withdrawn', 'TeamJoinRequest', $joinRequest->id, [
            'status' => JoinRequestStatus::Pending->value,
        ], [
            'status' => JoinRequestStatus::Withdrawn->value,
        ], $user);
    }

    public function approveJoinRequest(User $captain, TeamJoinRequest $joinRequest): void
    {
        DB::transaction(function () use ($captain, $joinRequest): void {
            $lockedRequest = TeamJoinRequest::whereKey($joinRequest->id)->lockForUpdate()->firstOrFail();
            if ($lockedRequest->status !== JoinRequestStatus::Pending) {
                throw new BusinessRuleException('Заявка уже рассмотрена.');
            }

            $team = Team::whereKey($lockedRequest->team_id)->lockForUpdate()->firstOrFail();
            $applicant = User::whereKey($lockedRequest->user_id)->lockForUpdate()->firstOrFail();

            $this->addUserToLockedTeam($team, $applicant);

            $lockedRequest->status = JoinRequestStatus::Approved;
            $lockedRequest->reviewed_by = $captain->id;
            $lockedRequest->reviewed_at = now();
            $lockedRequest->save();

            $applicant->notify(new EcoCityNotification(
                'Заявка в команду одобрена',
                "Ваша заявка на вступление в команду «{$team->name}» одобрена.",
                route('teams.show', $team)
            ));

            $this->auditService->log('join_request_approved', 'TeamJoinRequest', $lockedRequest->id, [
                'status' => JoinRequestStatus::Pending->value,
            ], [
                'status' => JoinRequestStatus::Approved->value,
                'user_id' => $applicant->id,
                'team_id' => $team->id,
            ], $captain);
        });
    }

    public function rejectJoinRequest(User $captain, TeamJoinRequest $joinRequest, ?string $comment = null): void
    {
        DB::transaction(function () use ($captain, $joinRequest, $comment): void {
            $lockedRequest = TeamJoinRequest::whereKey($joinRequest->id)->lockForUpdate()->firstOrFail();
            if ($lockedRequest->status !== JoinRequestStatus::Pending) {
                throw new BusinessRuleException('Заявка уже рассмотрена.');
            }

            $lockedRequest->status = JoinRequestStatus::Rejected;
            $lockedRequest->comment = $comment;
            $lockedRequest->reviewed_by = $captain->id;
            $lockedRequest->reviewed_at = now();
            $lockedRequest->save();

            $team = $lockedRequest->team;
            $applicant = $lockedRequest->user;
            if ($applicant !== null && $team !== null) {
                $msg = "Ваша заявка в команду «{$team->name}» отклонена.";
                if (filled($comment)) {
                    $msg .= " Комментарий: {$comment}";
                }
                $applicant->notify(new EcoCityNotification(
                    'Заявка в команду отклонена',
                    $msg,
                    route('teams.show', $team)
                ));
            }

            $this->auditService->log('join_request_rejected', 'TeamJoinRequest', $lockedRequest->id, [
                'status' => JoinRequestStatus::Pending->value,
            ], [
                'status' => JoinRequestStatus::Rejected->value,
                'comment' => $comment,
            ], $captain);
        });
    }

    public function addUserToLockedTeam(Team $team, User $user): void
    {
        if ($user->isAdmin()) {
            throw new BusinessRuleException(__('ecocity.admin_cannot_join_team'));
        }

        if ($team->is_disbanded) {
            throw new BusinessRuleException('Команда расформирована.');
        }

        $existingMembership = $user->activeMembership()->with('team')->lockForUpdate()->first();
        if ($existingMembership !== null) {
            throw new BusinessRuleException(__('ecocity.already_in_team', [
                'team' => $existingMembership->team->name,
            ]));
        }

        $maxTeamSize = (int) config('ecocity.max_team_size', 10);
        $currentCount = $team->activeMembers()->count();
        if ($currentCount >= $maxTeamSize) {
            throw new BusinessRuleException(__('ecocity.team_full', [
                'team' => $team->name,
                'max' => $maxTeamSize,
            ]));
        }

        $newCount = $currentCount + 1;
        $activeRegs = $team->activeRegistrations()->lockForUpdate()->get();

        foreach ($activeRegs as $reg) {
            $event = Event::whereKey($reg->event_id)->lockForUpdate()->firstOrFail();

            if ($reg->status === RegistrationStatus::Confirmed && $event->status === EventStatus::RegistrationClosed) {
                throw new BusinessRuleException(__('ecocity.membership_locked_closed', [
                    'event' => $event->title,
                ]));
            }

            if ($reg->status === RegistrationStatus::Confirmed && $event->status === EventStatus::RegistrationOpen) {
                $occupied = (int) $event->confirmedRegistrations()->sum('team_size');
                $available = max(0, $event->max_participants - $occupied);
                if ($available < 1) {
                    throw new BusinessRuleException(__('ecocity.membership_exceeds_limit', [
                        'event' => $event->title,
                        'available' => $available,
                        'required' => 1,
                    ]));
                }

                $reg->team_size = $newCount;
                $reg->save();

                EventRegistrationParticipant::firstOrCreate([
                    'registration_id' => $reg->id,
                    'user_id' => $user->id,
                ]);
            } elseif ($reg->status === RegistrationStatus::Waitlisted) {
                $reg->team_size = $newCount;
                $reg->save();
            }
        }

        TeamMember::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'is_captain' => false,
            'joined_at' => now(),
        ]);

        $this->cancelOtherPendingRequests($user, $team->id);
    }

    public function kickMember(User $captain, Team $team, User $target): void
    {
        if ($captain->id === $target->id) {
            throw new BusinessRuleException('Капитан не может исключить сам себя.');
        }

        DB::transaction(function () use ($captain, $team, $target): void {
            $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $this->removeMemberFromLockedTeam($lockedTeam, $target, LeaveReason::KickedByCaptain, $captain);

            $target->notify(new EcoCityNotification(
                'Исключение из команды',
                "Вы были исключены капитаном из команды «{$lockedTeam->name}».",
                route('teams.index')
            ));

            $this->auditService->log('team_member_kicked', 'Team', $lockedTeam->id, null, [
                'kicked_user_id' => $target->id,
            ], $captain);
        });
    }

    public function leaveTeam(User $user, Team $team): void
    {
        DB::transaction(function () use ($user, $team): void {
            $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $membership = $lockedTeam->activeMembers()->where('user_id', $user->id)->lockForUpdate()->first();
            if ($membership === null) {
                throw new BusinessRuleException('Вы не являетесь участником этой команды.');
            }

            $activeCount = $lockedTeam->activeMembers()->count();
            if ($membership->is_captain && $activeCount > 1) {
                throw new BusinessRuleException(__('ecocity.captain_cannot_leave'));
            }

            if ($membership->is_captain && $activeCount === 1) {
                $this->disbandLockedTeam($lockedTeam, $membership, LeaveReason::LeftSelf, $user);

                return;
            }

            $this->removeMemberFromLockedTeam($lockedTeam, $user, LeaveReason::LeftSelf, $user);

            $this->auditService->log('team_member_left', 'Team', $lockedTeam->id, null, [
                'user_id' => $user->id,
            ], $user);
        });
    }

    public function removeUserOnBlock(User $lockedUser, User $admin): void
    {
        $membership = $lockedUser->activeMembership()->lockForUpdate()->first();
        if ($membership === null) {
            return;
        }

        $lockedTeam = Team::whereKey($membership->team_id)->lockForUpdate()->firstOrFail();
        $activeCount = $lockedTeam->activeMembers()->count();

        if ($membership->is_captain && $activeCount > 1) {
            throw new BusinessRuleException(__('ecocity.captain_must_transfer_before_block'));
        }

        if ($membership->is_captain && $activeCount === 1) {
            $this->disbandLockedTeam($lockedTeam, $membership, LeaveReason::Blocked, $admin);

            return;
        }

        $this->removeMemberFromLockedTeam($lockedTeam, $lockedUser, LeaveReason::Blocked, $admin);
    }

    public function transferCaptaincy(User $captain, Team $team, User $newCaptain): void
    {
        if ($captain->id === $newCaptain->id) {
            throw new BusinessRuleException('Вы уже являетесь капитаном этой команды.');
        }

        DB::transaction(function () use ($captain, $team, $newCaptain): void {
            $lockedTeam = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();
            $oldCapMember = $lockedTeam->activeMembers()->where('user_id', $captain->id)->where('is_captain', true)->lockForUpdate()->first();
            $newCapMember = $lockedTeam->activeMembers()->where('user_id', $newCaptain->id)->lockForUpdate()->first();

            if ($oldCapMember === null || $newCapMember === null) {
                throw new BusinessRuleException('Передача капитанства возможна только участнику своей команды.');
            }

            $oldCapMember->is_captain = false;
            $oldCapMember->save();

            $newCapMember->is_captain = true;
            $newCapMember->save();

            $members = $lockedTeam->activeMembers()->with('user')->get()->pluck('user')->filter();
            Notification::send($members, new EcoCityNotification(
                'Передача прав капитана',
                "Капитаном команды «{$lockedTeam->name}» назначен(а) {$newCaptain->name}.",
                route('teams.show', $lockedTeam)
            ));

            $this->auditService->log('captaincy_transferred', 'Team', $lockedTeam->id, [
                'captain_id' => $captain->id,
            ], [
                'captain_id' => $newCaptain->id,
            ], $captain);
        });
    }

    private function removeMemberFromLockedTeam(Team $team, User $target, LeaveReason $reason, User $actor): void
    {
        $membership = $team->activeMembers()->where('user_id', $target->id)->lockForUpdate()->first();
        if ($membership === null) {
            throw new BusinessRuleException('Пользователь не состоит в этой команде.');
        }

        $currentCount = $team->activeMembers()->count();
        $newCount = $currentCount - 1;
        $minTeamSize = (int) config('ecocity.min_team_size', 2);

        $activeRegs = $team->activeRegistrations()->lockForUpdate()->get();
        $eventsToProcessWaitlist = [];

        foreach ($activeRegs as $reg) {
            $event = Event::whereKey($reg->event_id)->lockForUpdate()->firstOrFail();

            if ($reg->status === RegistrationStatus::Confirmed && $event->status === EventStatus::RegistrationClosed) {
                throw new BusinessRuleException(__('ecocity.membership_locked_closed', [
                    'event' => $event->title,
                ]));
            }

            if ($reg->status === RegistrationStatus::Confirmed && $event->status === EventStatus::RegistrationOpen) {
                if ($newCount < $minTeamSize) {
                    throw new BusinessRuleException(__('ecocity.min_team_size', ['min' => $minTeamSize]));
                }

                $reg->team_size = $newCount;
                $reg->save();

                EventRegistrationParticipant::where('registration_id', $reg->id)
                    ->where('user_id', $target->id)
                    ->delete();

                $eventsToProcessWaitlist[] = $event;
            } elseif ($reg->status === RegistrationStatus::Waitlisted) {
                $reg->team_size = $newCount;
                $reg->save();
            }
        }

        $membership->left_at = now();
        $membership->leave_reason = $reason;
        $membership->save();

        foreach ($eventsToProcessWaitlist as $event) {
            $this->waitlistService->processForLockedEvent($event);
        }
    }

    private function disbandLockedTeam(Team $team, TeamMember $soleMembership, LeaveReason $reason, User $actor): void
    {
        $activeRegs = $team->activeRegistrations()->lockForUpdate()->get();
        $eventsToProcessWaitlist = [];

        foreach ($activeRegs as $reg) {
            $event = Event::whereKey($reg->event_id)->lockForUpdate()->firstOrFail();

            if ($reg->status === RegistrationStatus::Confirmed && $event->status === EventStatus::RegistrationClosed) {
                throw new BusinessRuleException(__('ecocity.membership_locked_closed', [
                    'event' => $event->title,
                ]));
            }

            $wasConfirmedOpen = $reg->status === RegistrationStatus::Confirmed && $event->status === EventStatus::RegistrationOpen;

            $reg->status = RegistrationStatus::CancelledByTeam;
            $reg->cancelled_at = now();
            $reg->reason = 'Команда расформирована.';
            $reg->save();

            if ($wasConfirmedOpen) {
                $eventsToProcessWaitlist[] = $event;
            }
        }

        $soleMembership->left_at = now();
        $soleMembership->leave_reason = $reason;
        $soleMembership->save();

        $team->is_disbanded = true;
        $team->disbanded_at = now();
        $team->save();

        $team->joinRequests()
            ->where('status', JoinRequestStatus::Pending->value)
            ->update(['status' => JoinRequestStatus::Cancelled->value, 'reviewed_at' => now()]);

        $team->invites()
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        foreach ($eventsToProcessWaitlist as $event) {
            $this->waitlistService->processForLockedEvent($event);
        }

        $this->auditService->log('team_disbanded', 'Team', $team->id, [
            'is_disbanded' => false,
        ], [
            'is_disbanded' => true,
            'reason' => $reason->value,
        ], $actor);
    }

    private function cancelOtherPendingRequests(User $user, int $excludeTeamId): void
    {
        $others = TeamJoinRequest::with('team')
            ->where('user_id', $user->id)
            ->where('team_id', '!=', $excludeTeamId)
            ->where('status', JoinRequestStatus::Pending->value)
            ->get();

        foreach ($others as $req) {
            $req->status = JoinRequestStatus::Cancelled;
            $req->reviewed_at = now();
            $req->save();

            $teamName = $req->team?->name ?? '';
            $user->notify(new EcoCityNotification(
                'Заявка в команду аннулирована',
                "Ваша заявка в команду «{$teamName}» аннулирована, так как вы вступили в другую команду.",
                route('teams.index')
            ));
        }
    }
}
