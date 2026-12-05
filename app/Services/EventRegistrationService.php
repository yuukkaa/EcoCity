<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\InsufficientSeatsException;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationParticipant;
use App\Models\Team;
use App\Models\User;
use App\Notifications\EcoCityNotification;
use App\Support\DateTimeHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class EventRegistrationService
{
    public function __construct(
        private readonly WaitlistService $waitlistService,
        private readonly AuditService $auditService,
        private readonly StatsService $statsService
    ) {}

    public function registerTeam(User $captain, Event $event): EventRegistration
    {
        return $this->attemptRegistration($captain, $event, false);
    }

    public function joinWaitlist(User $captain, Event $event): EventRegistration
    {
        return $this->attemptRegistration($captain, $event, true);
    }

    public function cancelRegistration(User $captain, Event $event): void
    {
        $membership = $captain->activeMembership()->with('team')->first();
        if ($membership === null || ! $membership->is_captain || $membership->team === null) {
            abort(403);
        }

        DB::transaction(function () use ($captain, $event, $membership): void {
            $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($lockedEvent->status !== EventStatus::RegistrationOpen || $lockedEvent->registration_ends_at->isPast()) {
                throw new BusinessRuleException(__('ecocity.registration_closed', [
                    'event' => $lockedEvent->title,
                ]));
            }

            $registration = EventRegistration::where('event_id', $lockedEvent->id)
                ->where('team_id', $membership->team_id)
                ->whereIn('status', [
                    RegistrationStatus::Confirmed->value,
                    RegistrationStatus::Waitlisted->value,
                ])
                ->lockForUpdate()
                ->first();

            if ($registration === null) {
                throw new BusinessRuleException('Активная регистрация команды не найдена.');
            }

            $wasConfirmed = $registration->status === RegistrationStatus::Confirmed;

            $registration->status = RegistrationStatus::CancelledByTeam;
            $registration->cancelled_at = now();
            $registration->save();

            if ($wasConfirmed) {
                $this->waitlistService->processForLockedEvent($lockedEvent);
            }

            $this->auditService->log('event_registration_cancelled', 'EventRegistration', $registration->id, [
                'status' => $wasConfirmed ? RegistrationStatus::Confirmed->value : RegistrationStatus::Waitlisted->value,
            ], [
                'status' => RegistrationStatus::CancelledByTeam->value,
            ], $captain);
        });
    }

    public function excludeTeam(User $admin, Event $event, EventRegistration $registration, string $reason): void
    {
        if ($registration->event_id !== $event->id) {
            abort(404);
        }

        DB::transaction(function () use ($admin, $event, $registration, $reason): void {
            $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $lockedReg = EventRegistration::whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if (! $lockedReg->status->isActive()) {
                throw new BusinessRuleException('Регистрация уже не является действующей.');
            }

            $wasConfirmed = $lockedReg->status === RegistrationStatus::Confirmed;
            $oldStatus = $lockedReg->status->value;

            $lockedReg->status = RegistrationStatus::ExcludedByAdmin;
            $lockedReg->reason = $reason;
            $lockedReg->cancelled_at = now();
            $lockedReg->save();

            if ($wasConfirmed && $lockedEvent->status === EventStatus::RegistrationOpen) {
                $this->waitlistService->processForLockedEvent($lockedEvent);
            }

            $team = Team::with('activeMembers.user')->find($lockedReg->team_id);
            if ($team !== null) {
                $users = $team->activeMembers->pluck('user')->filter();
                Notification::send($users, new EcoCityNotification(
                    'Команда исключена из мероприятия',
                    "Команда «{$team->name}» исключена из мероприятия «{$lockedEvent->title}». Причина: {$reason}",
                    route('events.show', $lockedEvent)
                ));
            }

            $this->auditService->log('event_team_excluded', 'EventRegistration', $lockedReg->id, [
                'status' => $oldStatus,
            ], [
                'status' => RegistrationStatus::ExcludedByAdmin->value,
                'reason' => $reason,
            ], $admin);
        });
    }

    /**
     * @param  list<int>  $attendedIds
     */
    public function saveAttendance(User $admin, Event $event, array $attendedIds): void
    {
        if ($event->status !== EventStatus::Completed || now()->gt($event->ends_at->copy()->addDays(7))) {
            throw new BusinessRuleException(__('ecocity.attendance_window_expired'));
        }

        $attendedMap = array_flip(array_map('intval', $attendedIds));

        DB::transaction(function () use ($admin, $event, $attendedMap): void {
            $participants = EventRegistrationParticipant::query()
                ->whereHas('registration', function ($q) use ($event): void {
                    $q->where('event_id', $event->id)
                        ->where('status', RegistrationStatus::Confirmed->value);
                })
                ->get();

            foreach ($participants as $participant) {
                $participant->attended = isset($attendedMap[$participant->id]);
                $participant->marked_at = now();
                $participant->marked_by = $admin->id;
                $participant->save();
            }

            $this->auditService->log('event_attendance_saved', 'Event', $event->id, null, [
                'attended_count' => count($attendedMap),
            ], $admin);
        });

        $this->statsService->forgetCache();
    }

    private function attemptRegistration(User $captain, Event $event, bool $allowWaitlist): EventRegistration
    {
        $membership = $captain->activeMembership()->with('team')->first();
        if ($membership === null || ! $membership->is_captain || $membership->team === null) {
            abort(403);
        }

        return DB::transaction(function () use ($captain, $event, $membership, $allowWaitlist): EventRegistration {
            $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $team = Team::whereKey($membership->team_id)->lockForUpdate()->firstOrFail();

            if ($team->is_disbanded) {
                throw new BusinessRuleException('Команда расформирована.');
            }

            if ($lockedEvent->status !== EventStatus::RegistrationOpen || $lockedEvent->registration_ends_at->isPast()) {
                throw new BusinessRuleException(__('ecocity.registration_closed', [
                    'event' => $lockedEvent->title,
                ]));
            }

            if ($lockedEvent->registration_starts_at->isFuture()) {
                throw new BusinessRuleException(__('ecocity.registration_not_started', [
                    'event' => $lockedEvent->title,
                    'datetime' => DateTimeHelper::format($lockedEvent->registration_starts_at),
                ]));
            }

            $alreadyActive = EventRegistration::where('event_id', $lockedEvent->id)
                ->where('team_id', $team->id)
                ->whereIn('status', [
                    RegistrationStatus::Confirmed->value,
                    RegistrationStatus::Waitlisted->value,
                ])
                ->exists();

            if ($alreadyActive) {
                throw new BusinessRuleException(__('ecocity.already_registered', [
                    'team' => $team->name,
                ]));
            }

            $activeMembers = $team->activeMembers()->with('user')->get();
            $teamSize = $activeMembers->count();
            $minTeamSize = (int) config('ecocity.min_team_size', 2);

            if ($teamSize < $minTeamSize) {
                throw new BusinessRuleException(__('ecocity.min_team_size', [
                    'min' => $minTeamSize,
                ]));
            }

            $conflicting = EventRegistration::query()
                ->with('event')
                ->where('team_id', $team->id)
                ->where('event_id', '!=', $lockedEvent->id)
                ->whereIn('status', [
                    RegistrationStatus::Confirmed->value,
                    RegistrationStatus::Waitlisted->value,
                ])
                ->whereHas('event', function ($q) use ($lockedEvent): void {
                    $q->where('starts_at', '<', $lockedEvent->ends_at)
                        ->where('ends_at', '>', $lockedEvent->starts_at);
                })
                ->first();

            if ($conflicting !== null) {
                throw new BusinessRuleException(__('ecocity.time_conflict', [
                    'team' => $team->name,
                    'event' => $conflicting->event->title,
                ]));
            }

            $occupied = (int) $lockedEvent->confirmedRegistrations()->sum('team_size');
            $available = max(0, $lockedEvent->max_participants - $occupied);

            if ($available >= $teamSize) {
                $registration = new EventRegistration([
                    'event_id' => $lockedEvent->id,
                    'team_id' => $team->id,
                    'team_size' => $teamSize,
                    'confirmed_at' => now(),
                ]);
                $registration->status = RegistrationStatus::Confirmed;
                $registration->save();

                foreach ($activeMembers as $member) {
                    EventRegistrationParticipant::create([
                        'registration_id' => $registration->id,
                        'user_id' => $member->user_id,
                    ]);
                }

                $users = $activeMembers->pluck('user')->filter();
                Notification::send($users, new EcoCityNotification(
                    'Регистрация команды подтверждена',
                    "Команда «{$team->name}» зарегистрирована на мероприятие «{$lockedEvent->title}».",
                    route('events.show', $lockedEvent)
                ));

                $this->auditService->log('event_team_registered', 'EventRegistration', $registration->id, null, [
                    'event_id' => $lockedEvent->id,
                    'team_id' => $team->id,
                    'team_size' => $teamSize,
                ], $captain);

                return $registration;
            }

            if (! $allowWaitlist) {
                throw new InsufficientSeatsException(__('ecocity.insufficient_spots', [
                    'required' => $teamSize,
                    'available' => $available,
                ]));
            }

            $registration = new EventRegistration([
                'event_id' => $lockedEvent->id,
                'team_id' => $team->id,
                'team_size' => $teamSize,
                'waitlisted_at' => now(6),
            ]);
            $registration->status = RegistrationStatus::Waitlisted;
            $registration->save();

            $this->auditService->log('event_team_waitlisted', 'EventRegistration', $registration->id, null, [
                'event_id' => $lockedEvent->id,
                'team_id' => $team->id,
                'team_size' => $teamSize,
            ], $captain);

            return $registration;
        });
    }
}
