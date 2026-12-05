<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistrationParticipant;
use App\Services\ReportService;
use App\Support\DateTimeHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService) {}

    public function index(Request $request): View
    {
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $fromUtc = null;
        $toUtc = null;

        if ($dateFrom !== '') {
            try {
                $fromUtc = Carbon::parse($dateFrom, DateTimeHelper::DISPLAY_TZ)->startOfDay()->utc();
            } catch (\Throwable) {
            }
        }

        if ($dateTo !== '') {
            try {
                $toUtc = Carbon::parse($dateTo, DateTimeHelper::DISPLAY_TZ)->endOfDay()->utc();
            } catch (\Throwable) {
            }
        }

        $areaSummary = $this->reportService->areaSummary($fromUtc, $toUtc);
        $topVolunteers = $this->reportService->topVolunteers($fromUtc, $toUtc);

        $eventsQuery = Event::query()->with('area')
            ->withSum(['registrations as occupied_seats' => function ($q): void {
                $q->where('status', RegistrationStatus::Confirmed->value);
            }], 'team_size')
            ->orderByDesc('starts_at');

        if ($fromUtc !== null) {
            $eventsQuery->where('starts_at', '>=', $fromUtc);
        }
        if ($toUtc !== null) {
            $eventsQuery->where('starts_at', '<=', $toUtc);
        }

        $events = $eventsQuery->paginate(15)->withQueryString();

        return view('reports.index', [
            'areaSummary' => $areaSummary,
            'topVolunteers' => $topVolunteers,
            'events' => $events,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    public function event(Event $event): View
    {
        $event->load([
            'area',
            'confirmedRegistrations.team',
            'confirmedRegistrations.participants.user',
        ]);

        $totalParticipants = 0;
        $attendedParticipants = 0;

        foreach ($event->confirmedRegistrations as $reg) {
            foreach ($reg->participants as $part) {
                $totalParticipants++;
                if ($part->attended) {
                    $attendedParticipants++;
                }
            }
        }

        return view('reports.event', [
            'event' => $event,
            'totalParticipants' => $totalParticipants,
            'attendedParticipants' => $attendedParticipants,
        ]);
    }

    public function exportEventCsv(Event $event): StreamedResponse
    {
        $filename = "event_{$event->id}_report_".now()->format('Ymd_His').'.csv';

        $query = EventRegistrationParticipant::query()
            ->with(['registration.team', 'user'])
            ->whereHas('registration', function ($q) use ($event): void {
                $q->where('event_id', $event->id)
                    ->where('status', RegistrationStatus::Confirmed->value);
            })
            ->orderBy('registration_id')
            ->orderBy('id');

        return response()->streamDownload(function () use ($query, $event): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Мероприятие',
                'Дата проведения',
                'Команда',
                'Участник',
                'Email',
                'Телефон',
                'Присутствие',
                'Время отметки',
            ], ';');

            foreach ($query->lazy(200) as $participant) {
                fputcsv($handle, [
                    $event->title,
                    DateTimeHelper::format($event->starts_at),
                    $participant->registration?->team?->name ?? '—',
                    $participant->user?->name ?? '—',
                    $participant->user?->email ?? '—',
                    $participant->user?->formattedPhone() ?? '—',
                    $participant->attended ? 'Присутствовал' : 'Отсутствовал',
                    DateTimeHelper::format($participant->marked_at),
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
