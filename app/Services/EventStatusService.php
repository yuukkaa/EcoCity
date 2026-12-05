<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Mail\EventCancelledMail;
use App\Models\Event;
use App\Models\EventStatusHistory;
use App\Models\User;
use App\Notifications\EcoCityNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

class EventStatusService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly StatsService $statsService
    ) {}

    public function transition(
        Event $event,
        EventStatus $targetStatus,
        ?User $actor,
        ?string $comment = null,
        ?string $cancellationReason = null,
        bool $isSystem = false
    ): Event {
        $mailRecipients = [];

        $updated = DB::transaction(function () use ($event, $targetStatus, $actor, $comment, $cancellationReason, $isSystem, &$mailRecipients): Event {
            $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $fromStatus = $locked->status;

            if (! $fromStatus->canTransitionTo($targetStatus)) {
                throw new BusinessRuleException(__('ecocity.invalid_status_transition', [
                    'from' => $fromStatus->label(),
                    'to' => $targetStatus->label(),
                ]));
            }

            if ($fromStatus === EventStatus::Draft && $targetStatus === EventStatus::RegistrationOpen) {
                if ($locked->registration_ends_at->isPast()) {
                    throw new BusinessRuleException('Нельзя открыть регистрацию: дата окончания регистрации уже в прошлом.');
                }
            }

            if ($fromStatus === EventStatus::RegistrationOpen && $targetStatus === EventStatus::Draft) {
                if ($locked->registrations()->exists()) {
                    throw new BusinessRuleException(__('ecocity.event_cannot_revert_to_draft'));
                }
            }

            if ($fromStatus === EventStatus::RegistrationClosed && $targetStatus === EventStatus::RegistrationOpen) {
                if ($locked->starts_at->isPast() || $locked->registration_ends_at->isPast()) {
                    throw new BusinessRuleException(__('ecocity.event_cannot_reopen'));
                }
            }

            if ($fromStatus === EventStatus::RegistrationClosed && $targetStatus === EventStatus::Completed) {
                if ($locked->ends_at->isFuture()) {
                    throw new BusinessRuleException(__('ecocity.event_cannot_complete_early'));
                }
            }

            if ($targetStatus === EventStatus::Cancelled) {
                $reason = trim((string) $cancellationReason);
                if (mb_strlen($reason, 'UTF-8') < 10) {
                    throw new BusinessRuleException(__('ecocity.event_cancel_reason_required'));
                }
                $locked->cancellation_reason = $reason;
            }

            $locked->status = $targetStatus;
            $locked->version = $locked->version + 1;
            $locked->save();

            if ($targetStatus === EventStatus::RegistrationClosed) {
                $this->expireWaitlistForLockedEvent($locked);
            }

            if ($targetStatus === EventStatus::Cancelled) {
                $mailRecipients = $this->cancelRegistrationsForLockedEvent($locked);
            }

            EventStatusHistory::create([
                'event_id' => $locked->id,
                'from_status' => $fromStatus->value,
                'to_status' => $targetStatus->value,
                'changed_by' => $isSystem ? null : $actor?->id,
                'is_system' => $isSystem,
                'comment' => $targetStatus === EventStatus::Cancelled ? $locked->cancellation_reason : $comment,
                'created_at' => now(),
            ]);

            $this->auditService->log('event_status_changed', 'Event', $locked->id, [
                'status' => $fromStatus->value,
            ], [
                'status' => $targetStatus->value,
                'comment' => $comment,
            ], $actor, $isSystem);

            return $locked;
        });

        foreach ($mailRecipients as $recipient) {
            Mail::to($recipient->email)->queue(new EventCancelledMail($updated, $recipient->name));
        }

        $this->statsService->forgetCache();

        return $updated;
    }

    private function expireWaitlistForLockedEvent(Event $event): void
    {
        $waitlisted = $event->waitlistedRegistrations()
            ->with('team.captainMembership.user')
            ->lockForUpdate()
            ->get();

        foreach ($waitlisted as $reg) {
            $reg->status = RegistrationStatus::WaitlistExpired;
            $reg->cancelled_at = now();
            $reg->save();

            $captain = $reg->team?->captainMembership?->user;
            if ($captain !== null) {
                $captain->notify(new EcoCityNotification(
                    'Лист ожидания истёк',
                    "Регистрация на мероприятие «{$event->title}» закрыта. Заявка команды «{$reg->team->name}» в листе ожидания не была подтверждена.",
                    route('events.show', $event)
                ));
            }
        }
    }

    /**
     * @return list<User>
     */
    private function cancelRegistrationsForLockedEvent(Event $event): array
    {
        $activeRegs = $event->registrations()
            ->with('team.activeMembers.user')
            ->whereIn('status', [
                RegistrationStatus::Confirmed->value,
                RegistrationStatus::Waitlisted->value,
            ])
            ->lockForUpdate()
            ->get();

        $recipients = collect();

        foreach ($activeRegs as $reg) {
            $reg->status = RegistrationStatus::CancelledByEvent;
            $reg->cancelled_at = now();
            $reg->reason = $event->cancellation_reason;
            $reg->save();

            if ($reg->team !== null) {
                foreach ($reg->team->activeMembers as $member) {
                    if ($member->user !== null) {
                        $recipients->push($member->user);
                    }
                }
            }
        }

        $uniqueRecipients = $recipients->unique('id')->values();
        if ($uniqueRecipients->isNotEmpty()) {
            Notification::send($uniqueRecipients, new EcoCityNotification(
                'Мероприятие отменено',
                "Мероприятие «{$event->title}» отменено. Причина: {$event->cancellation_reason}",
                route('events.show', $event)
            ));
        }

        return $uniqueRecipients->all();
    }
}
