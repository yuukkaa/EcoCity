<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationParticipant;
use App\Models\Team;
use App\Notifications\EcoCityNotification;
use Illuminate\Support\Facades\Notification;

class WaitlistService
{
    public function __construct(private readonly AuditService $auditService) {}

    /**
     * Обрабатывает лист ожидания для уже заблокированного (FOR UPDATE) мероприятия.
     */
    public function processForLockedEvent(Event $event): void
    {
        if ($event->status !== EventStatus::RegistrationOpen || $event->registration_ends_at->isPast()) {
            return;
        }

        $minTeamSize = (int) config('ecocity.min_team_size', 2);
        $occupied = (int) $event->confirmedRegistrations()->sum('team_size');

        $waitlisted = $event->waitlistedRegistrations()->lockForUpdate()->get();

        foreach ($waitlisted as $registration) {
            $team = Team::whereKey($registration->team_id)->lockForUpdate()->first();
            if ($team === null || $team->is_disbanded) {
                continue;
            }

            $activeMembers = $team->activeMembers()->with('user')->get();
            $teamSize = $activeMembers->count();

            if ($teamSize < $minTeamSize) {
                continue;
            }

            $available = max(0, $event->max_participants - $occupied);
            if ($teamSize > $available) {
                continue;
            }

            if ($this->hasTimeConflict($team, $event)) {
                continue;
            }

            $registration->status = RegistrationStatus::Confirmed;
            $registration->team_size = $teamSize;
            $registration->confirmed_at = now();
            $registration->save();

            foreach ($activeMembers as $member) {
                EventRegistrationParticipant::firstOrCreate([
                    'registration_id' => $registration->id,
                    'user_id' => $member->user_id,
                ]);
            }

            $occupied += $teamSize;

            $users = $activeMembers->pluck('user')->filter();
            Notification::send($users, new EcoCityNotification(
                'Регистрация команды подтверждена',
                "Команда «{$team->name}» переведена из листа ожидания и подтверждена на мероприятие «{$event->title}».",
                route('events.show', $event)
            ));

            $this->auditService->log('waitlist_promoted', 'EventRegistration', $registration->id, [
                'status' => RegistrationStatus::Waitlisted->value,
            ], [
                'status' => RegistrationStatus::Confirmed->value,
                'team_size' => $teamSize,
            ], null, true);
        }
    }

    private function hasTimeConflict(Team $team, Event $event): bool
    {
        return EventRegistration::query()
            ->where('team_id', $team->id)
            ->where('event_id', '!=', $event->id)
            ->whereIn('status', [
                RegistrationStatus::Confirmed->value,
                RegistrationStatus::Waitlisted->value,
            ])
            ->whereHas('event', function ($q) use ($event): void {
                $q->where('starts_at', '<', $event->ends_at)
                    ->where('ends_at', '>', $event->starts_at);
            })
            ->exists();
    }
}
