<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\EventStatusHistory;
use App\Models\User;
use App\Notifications\EcoCityNotification;
use App\Support\DateTimeHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class EventService
{
    public function __construct(
        private readonly EventImageService $imageService,
        private readonly WaitlistService $waitlistService,
        private readonly AuditService $auditService,
        private readonly StatsService $statsService
    ) {}

    public function create(User $admin, array $data, ?UploadedFile $imageFile): Event
    {
        $paths = $imageFile ? $this->imageService->processAndStore($imageFile) : null;

        try {
            return DB::transaction(function () use ($admin, $data, $paths): Event {
                $event = new Event([
                    'title' => $data['title'],
                    'area_id' => $data['area_id'],
                    'description' => $data['description'],
                    'starts_at' => DateTimeHelper::parseFromAlmaty($data['starts_at']),
                    'ends_at' => DateTimeHelper::parseFromAlmaty($data['ends_at']),
                    'location' => $data['location'],
                    'max_participants' => (int) $data['max_participants'],
                    'registration_starts_at' => DateTimeHelper::parseFromAlmaty($data['registration_starts_at']),
                    'registration_ends_at' => DateTimeHelper::parseFromAlmaty($data['registration_ends_at']),
                    'image_path' => $paths['image_path'] ?? null,
                    'thumb_path' => $paths['thumb_path'] ?? null,
                    'version' => 1,
                    'created_by' => $admin->id,
                ]);
                $event->status = EventStatus::Draft;
                $event->save();

                EventStatusHistory::create([
                    'event_id' => $event->id,
                    'from_status' => null,
                    'to_status' => EventStatus::Draft->value,
                    'changed_by' => $admin->id,
                    'is_system' => false,
                    'comment' => 'Мероприятие создано',
                    'created_at' => now(),
                ]);

                $this->auditService->log('event_created', 'Event', $event->id, null, [
                    'title' => $event->title,
                    'status' => $event->status->value,
                ], $admin);

                return $event;
            });
        } catch (\Throwable $e) {
            if ($paths !== null) {
                $this->imageService->delete($paths['image_path'], $paths['thumb_path']);
            }
            throw $e;
        }
    }

    public function update(
        Event $event,
        User $admin,
        array $data,
        ?UploadedFile $imageFile,
        bool $removeImage
    ): Event {
        $newPaths = $imageFile ? $this->imageService->processAndStore($imageFile) : null;
        $oldImage = $event->image_path;
        $oldThumb = $event->thumb_path;
        $deleteOldImages = false;

        try {
            $updated = DB::transaction(function () use ($event, $admin, $data, $newPaths, $removeImage, &$deleteOldImages): Event {
                $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

                if ((int) $data['version'] !== (int) $locked->version) {
                    throw new BusinessRuleException(__('ecocity.optimistic_lock'));
                }

                $newStartsAt = DateTimeHelper::parseFromAlmaty($data['starts_at']);
                $newEndsAt = DateTimeHelper::parseFromAlmaty($data['ends_at']);
                $newRegStartsAt = DateTimeHelper::parseFromAlmaty($data['registration_starts_at']);
                $newRegEndsAt = DateTimeHelper::parseFromAlmaty($data['registration_ends_at']);
                $newMax = (int) $data['max_participants'];

                $lockedStatuses = [
                    EventStatus::RegistrationClosed,
                    EventStatus::Completed,
                    EventStatus::Cancelled,
                ];

                if (in_array($locked->status, $lockedStatuses, true)) {
                    $newStartsAt = $locked->starts_at;
                    $newEndsAt = $locked->ends_at;
                    $newMax = $locked->max_participants;
                }

                if (in_array($locked->status, [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed], true)) {
                    $occupied = (int) $locked->confirmedRegistrations()->sum('team_size');
                    if ($newMax < $occupied) {
                        throw new BusinessRuleException(__('ecocity.event_max_below_occupied', [
                            'occupied' => $occupied,
                        ]));
                    }
                }

                $oldValues = [
                    'title' => $locked->title,
                    'starts_at' => $locked->starts_at?->toIso8601String(),
                    'ends_at' => $locked->ends_at?->toIso8601String(),
                    'location' => $locked->location,
                    'max_participants' => $locked->max_participants,
                ];

                $scheduleOrPlaceChanged = $locked->starts_at->ne($newStartsAt)
                    || $locked->ends_at->ne($newEndsAt)
                    || $locked->location !== $data['location'];

                $limitIncreased = $newMax > $locked->max_participants;

                $locked->title = $data['title'];
                $locked->area_id = (int) $data['area_id'];
                $locked->description = $data['description'];
                $locked->starts_at = $newStartsAt;
                $locked->ends_at = $newEndsAt;
                $locked->location = $data['location'];
                $locked->max_participants = $newMax;
                $locked->registration_starts_at = $newRegStartsAt;
                $locked->registration_ends_at = $newRegEndsAt;

                if ($newPaths !== null) {
                    $locked->image_path = $newPaths['image_path'];
                    $locked->thumb_path = $newPaths['thumb_path'];
                    $deleteOldImages = true;
                } elseif ($removeImage) {
                    $locked->image_path = null;
                    $locked->thumb_path = null;
                    $deleteOldImages = true;
                }

                $locked->version = $locked->version + 1;
                $locked->save();

                if ($limitIncreased && $locked->status === EventStatus::RegistrationOpen) {
                    $this->waitlistService->processForLockedEvent($locked);
                }

                if ($scheduleOrPlaceChanged) {
                    $participants = User::whereHas('registrationParticipants.registration', function ($q) use ($locked): void {
                        $q->where('event_id', $locked->id)
                            ->where('status', RegistrationStatus::Confirmed->value);
                    })->get();

                    if ($participants->isNotEmpty()) {
                        Notification::send($participants, new EcoCityNotification(
                            'Изменены условия мероприятия',
                            "У мероприятия «{$locked->title}» изменились дата, время или адрес проведения (".DateTimeHelper::format($locked->starts_at).", {$locked->location}).",
                            route('events.show', $locked)
                        ));
                    }
                }

                $this->auditService->log('event_updated', 'Event', $locked->id, $oldValues, [
                    'title' => $locked->title,
                    'starts_at' => $locked->starts_at->toIso8601String(),
                    'ends_at' => $locked->ends_at->toIso8601String(),
                    'location' => $locked->location,
                    'max_participants' => $locked->max_participants,
                ], $admin);

                return $locked;
            });
        } catch (\Throwable $e) {
            if ($newPaths !== null) {
                $this->imageService->delete($newPaths['image_path'], $newPaths['thumb_path']);
            }
            throw $e;
        }

        if ($deleteOldImages) {
            $this->imageService->delete($oldImage, $oldThumb);
        }

        return $updated;
    }

    public function delete(Event $event, User $admin): void
    {
        if ($event->status !== EventStatus::Draft) {
            throw new BusinessRuleException(__('ecocity.event_delete_only_draft'));
        }

        if ($event->registrations()->exists()) {
            throw new BusinessRuleException('Нельзя удалить мероприятие, у которого есть регистрации.');
        }

        $imagePath = $event->image_path;
        $thumbPath = $event->thumb_path;

        DB::transaction(function () use ($event, $admin): void {
            $this->auditService->log('event_deleted', 'Event', $event->id, [
                'title' => $event->title,
            ], null, $admin);
            $event->delete();
        });

        $this->imageService->delete($imagePath, $thumbPath);
        $this->statsService->forgetCache();
    }
}
