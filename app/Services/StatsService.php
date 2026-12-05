<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventRegistrationParticipant;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class StatsService
{
    public const CACHE_KEY = 'ecocity.public_stats';

    /**
     * @return array{volunteers_count: int, teams_count: int, completed_events_count: int, attended_participants_count: int}
     */
    public function getPublicStats(): array
    {
        $minutes = max(1, (int) config('ecocity.stats_cache_minutes', 10));

        return Cache::remember(self::CACHE_KEY, now()->addMinutes($minutes), function (): array {
            $volunteersCount = User::where('role', UserRole::User->value)
                ->where('is_blocked', false)
                ->count();

            $teamsCount = Team::where('is_disbanded', false)->count();

            $completedEventsCount = Event::where('status', EventStatus::Completed->value)->count();

            $attendedParticipantsCount = EventRegistrationParticipant::where('attended', true)
                ->whereHas('registration', function ($q): void {
                    $q->where('status', RegistrationStatus::Confirmed->value)
                        ->whereHas('event', fn ($e) => $e->where('status', EventStatus::Completed->value));
                })
                ->count();

            return [
                'volunteers_count' => $volunteersCount,
                'teams_count' => $teamsCount,
                'completed_events_count' => $completedEventsCount,
                'attended_participants_count' => $attendedParticipantsCount,
            ];
        });
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
