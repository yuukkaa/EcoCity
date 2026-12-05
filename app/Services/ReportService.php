<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function areaSummary(?Carbon $fromUtc, ?Carbon $toUtc): Collection
    {
        $eventStatsQuery = DB::table('areas')
            ->leftJoin('events', function ($join) use ($fromUtc, $toUtc): void {
                $join->on('events.area_id', '=', 'areas.id');
                if ($fromUtc !== null) {
                    $join->where('events.starts_at', '>=', $fromUtc);
                }
                if ($toUtc !== null) {
                    $join->where('events.starts_at', '<=', $toUtc);
                }
            })
            ->select([
                'areas.id',
                'areas.name',
                DB::raw('SUM(CASE WHEN events.status = "'.EventStatus::Draft->value.'" THEN 1 ELSE 0 END) as draft_count'),
                DB::raw('SUM(CASE WHEN events.status = "'.EventStatus::RegistrationOpen->value.'" THEN 1 ELSE 0 END) as open_count'),
                DB::raw('SUM(CASE WHEN events.status = "'.EventStatus::RegistrationClosed->value.'" THEN 1 ELSE 0 END) as closed_count'),
                DB::raw('SUM(CASE WHEN events.status = "'.EventStatus::Completed->value.'" THEN 1 ELSE 0 END) as completed_count'),
                DB::raw('SUM(CASE WHEN events.status = "'.EventStatus::Cancelled->value.'" THEN 1 ELSE 0 END) as cancelled_count'),
                DB::raw('COALESCE(SUM(CASE WHEN events.id IS NOT NULL AND events.status != "'.EventStatus::Draft->value.'" THEN events.max_participants ELSE 0 END), 0) as total_capacity'),
            ])
            ->groupBy('areas.id', 'areas.name', 'areas.sort_order')
            ->orderBy('areas.sort_order')
            ->get()
            ->keyBy('id');

        $participantStats = DB::table('areas')
            ->leftJoin('events', function ($join) use ($fromUtc, $toUtc): void {
                $join->on('events.area_id', '=', 'areas.id');
                if ($fromUtc !== null) {
                    $join->where('events.starts_at', '>=', $fromUtc);
                }
                if ($toUtc !== null) {
                    $join->where('events.starts_at', '<=', $toUtc);
                }
            })
            ->leftJoin('event_registrations', function ($join): void {
                $join->on('event_registrations.event_id', '=', 'events.id')
                    ->where('event_registrations.status', '=', RegistrationStatus::Confirmed->value);
            })
            ->leftJoin('event_registration_participants', 'event_registration_participants.registration_id', '=', 'event_registrations.id')
            ->select([
                'areas.id',
                DB::raw('COUNT(DISTINCT event_registrations.team_id) as unique_teams_count'),
                DB::raw('COUNT(DISTINCT event_registration_participants.user_id) as unique_participants_count'),
                DB::raw('COUNT(event_registration_participants.id) as confirmed_seats_count'),
                DB::raw('SUM(CASE WHEN events.status = "'.EventStatus::Completed->value.'" THEN 1 ELSE 0 END) as completed_snapshot_count'),
                DB::raw('SUM(CASE WHEN events.status = "'.EventStatus::Completed->value.'" AND event_registration_participants.attended = 1 THEN 1 ELSE 0 END) as attended_count'),
            ])
            ->groupBy('areas.id')
            ->get()
            ->keyBy('id');

        $avgFillQuery = DB::table('events')
            ->leftJoin('event_registrations', function ($join): void {
                $join->on('event_registrations.event_id', '=', 'events.id')
                    ->where('event_registrations.status', '=', RegistrationStatus::Confirmed->value);
            })
            ->where('events.status', '!=', EventStatus::Draft->value);

        if ($fromUtc !== null) {
            $avgFillQuery->where('events.starts_at', '>=', $fromUtc);
        }
        if ($toUtc !== null) {
            $avgFillQuery->where('events.starts_at', '<=', $toUtc);
        }

        $perEventFill = $avgFillQuery
            ->select([
                'events.id',
                'events.area_id',
                'events.max_participants',
                DB::raw('COALESCE(SUM(event_registrations.team_size), 0) as occupied'),
            ])
            ->groupBy('events.id', 'events.area_id', 'events.max_participants');

        $areaAvgFill = DB::query()
            ->fromSub($perEventFill, 'ev_fill')
            ->select([
                'area_id',
                DB::raw('ROUND(AVG(LEAST(100, (occupied / max_participants) * 100)), 1) as avg_fill_percent'),
            ])
            ->groupBy('area_id')
            ->get()
            ->keyBy('area_id');

        return $eventStatsQuery->map(function (object $row) use ($participantStats, $areaAvgFill): object {
            $p = $participantStats->get($row->id);
            $fill = $areaAvgFill->get($row->id);

            $completedSnap = (int) ($p->completed_snapshot_count ?? 0);
            $attended = (int) ($p->attended_count ?? 0);

            $row->unique_teams_count = (int) ($p->unique_teams_count ?? 0);
            $row->unique_participants_count = (int) ($p->unique_participants_count ?? 0);
            $row->avg_fill_percent = (float) ($fill->avg_fill_percent ?? 0.0);
            $row->attendance_percent = $completedSnap > 0 ? round(($attended / $completedSnap) * 100, 1) : 0.0;

            return $row;
        })->values();
    }

    public function topVolunteers(?Carbon $fromUtc, ?Carbon $toUtc, int $limit = 10): Collection
    {
        $query = DB::table('users')
            ->join('event_registration_participants', 'event_registration_participants.user_id', '=', 'users.id')
            ->join('event_registrations', 'event_registrations.id', '=', 'event_registration_participants.registration_id')
            ->join('events', 'events.id', '=', 'event_registrations.event_id')
            ->where('event_registrations.status', RegistrationStatus::Confirmed->value)
            ->where('events.status', EventStatus::Completed->value)
            ->where('event_registration_participants.attended', true);

        if ($fromUtc !== null) {
            $query->where('events.starts_at', '>=', $fromUtc);
        }
        if ($toUtc !== null) {
            $query->where('events.starts_at', '<=', $toUtc);
        }

        return $query
            ->select([
                'users.id',
                'users.name',
                'users.email',
                DB::raw('COUNT(DISTINCT events.id) as visited_events_count'),
            ])
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('visited_events_count')
            ->orderBy('users.name')
            ->limit($limit)
            ->get();
    }
}
