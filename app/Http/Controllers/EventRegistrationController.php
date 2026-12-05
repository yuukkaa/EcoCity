<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\InsufficientSeatsException;
use App\Http\Requests\Event\ExcludeTeamRequest;
use App\Http\Requests\Event\SaveAttendanceRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventRegistrationController extends Controller
{
    public function __construct(private readonly EventRegistrationService $registrationService) {}

    public function store(Request $request, Event $event): RedirectResponse
    {
        try {
            $this->registrationService->registerTeam($request->user(), $event);
        } catch (InsufficientSeatsException $e) {
            return redirect()->route('events.show', $event)
                ->with('offer_waitlist', $e->getMessage());
        } catch (BusinessRuleException $e) {
            return redirect()->route('events.show', $event)
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', $event)
            ->with('success', 'Команда успешно зарегистрирована на мероприятие.');
    }

    public function joinWaitlist(Request $request, Event $event): RedirectResponse
    {
        try {
            $registration = $this->registrationService->joinWaitlist($request->user(), $event);
        } catch (BusinessRuleException $e) {
            return redirect()->route('events.show', $event)
                ->with('error', $e->getMessage());
        }

        $msg = $registration->status === RegistrationStatus::Confirmed
            ? 'Появились свободные места — регистрация команды подтверждена!'
            : 'Команда поставлена в лист ожидания.';

        return redirect()->route('events.show', $event)->with('success', $msg);
    }

    public function cancel(Request $request, Event $event): RedirectResponse
    {
        try {
            $this->registrationService->cancelRegistration($request->user(), $event);
        } catch (BusinessRuleException $e) {
            return redirect()->route('events.show', $event)
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', $event)
            ->with('success', 'Регистрация команды отменена.');
    }

    public function exclude(ExcludeTeamRequest $request, Event $event, EventRegistration $registration): RedirectResponse
    {
        $this->authorize('manageRegistrations', $event);

        try {
            $this->registrationService->excludeTeam(
                $request->user(),
                $event,
                $registration,
                $request->validated('reason')
            );
        } catch (BusinessRuleException $e) {
            return redirect()->route('events.show', $event)
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', $event)
            ->with('success', 'Команда исключена из мероприятия.');
    }

    public function saveAttendance(SaveAttendanceRequest $request, Event $event): RedirectResponse
    {
        $this->authorize('markAttendance', $event);

        try {
            $this->registrationService->saveAttendance(
                $request->user(),
                $event,
                $request->validated('attended', [])
            );
        } catch (BusinessRuleException $e) {
            return redirect()->route('events.show', $event)
                ->with('error', $e->getMessage());
        }

        return redirect()->route('events.show', $event)
            ->with('success', 'Отметки присутствия сохранены.');
    }
}
