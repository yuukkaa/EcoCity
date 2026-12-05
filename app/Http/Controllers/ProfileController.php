<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\Area;
use App\Models\EventRegistrationParticipant;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly AuditService $auditService) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $membership = $user->activeMembership()->with('team')->first();

        $preferredArea = null;
        if (! empty($user->volunteer_preferences['preferred_area_id'])) {
            $preferredArea = Area::find($user->volunteer_preferences['preferred_area_id']);
        }

        $participations = EventRegistrationParticipant::query()
            ->with(['registration.event.area', 'registration.team'])
            ->where('user_id', $user->id)
            ->whereHas('registration', function ($q): void {
                $q->where('status', RegistrationStatus::Confirmed->value);
            })
            ->get();

        $upcomingParticipations = $participations->filter(function (EventRegistrationParticipant $p): bool {
            $event = $p->registration?->event;

            return $event !== null && in_array($event->status, [
                EventStatus::RegistrationOpen,
                EventStatus::RegistrationClosed,
            ], true);
        })->sortBy(fn ($p) => $p->registration->event->starts_at);

        $completedParticipations = $participations->filter(function (EventRegistrationParticipant $p): bool {
            $event = $p->registration?->event;

            return $event !== null && $event->status === EventStatus::Completed;
        })->sortByDesc(fn ($p) => $p->registration->event->starts_at);

        return view('profile.show', [
            'user' => $user,
            'membership' => $membership,
            'preferredArea' => $preferredArea,
            'upcomingParticipations' => $upcomingParticipations,
            'completedParticipations' => $completedParticipations,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $old = [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
        ];

        $user->fill($request->validated());
        $user->save();

        $this->auditService->log('profile_updated', 'User', $user->id, $old, [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
        ], $user);

        return redirect()->route('profile.show')
            ->with('success', 'Данные профиля обновлены.');
    }

    public function showPasswordForm(): View
    {
        return view('profile.password');
    }

    public function updatePassword(ChangePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $newPassword = $request->validated('password');

        $user->password = $newPassword;
        $user->must_change_password = false;
        $user->save();

        Auth::logoutOtherDevices($newPassword);

        $this->auditService->log('password_changed', 'User', $user->id, null, null, $user);

        return redirect()->route('profile.show')
            ->with('success', 'Пароль успешно изменён. Все остальные сессии завершены.');
    }
}
