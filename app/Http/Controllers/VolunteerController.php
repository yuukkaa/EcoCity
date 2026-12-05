<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Http\Requests\Volunteer\StoreVolunteerApplicationRequest;
use App\Models\Area;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\EcoCityNotification;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class VolunteerController extends Controller
{
    public function __construct(private readonly AuditService $auditService) {}

    public function create(): View
    {
        $areas = Area::orderBy('sort_order')->get();

        return view('volunteer.create', [
            'areas' => $areas,
            'timeOptions' => StoreVolunteerApplicationRequest::TIME_OPTIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Honeypot check: pretend success without saving
        if (filled($request->input('website'))) {
            return redirect()->route('volunteer.thanks');
        }

        $rateKey = 'volunteer-form|'.$request->ip();
        $maxPerHour = max(1, (int) config('ecocity.volunteer_form_rate_limit', 3));

        if (RateLimiter::tooManyAttempts($rateKey, $maxPerHour)) {
            abort(429);
        }

        $validated = app(StoreVolunteerApplicationRequest::class)->validated();

        RateLimiter::hit($rateKey, 3600);

        $application = DB::transaction(function () use ($validated): VolunteerApplication {
            $app = new VolunteerApplication([
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'participation_format' => $validated['participation_format'],
                'team_name' => $validated['team_name'] ?? null,
                'preferred_area_id' => $validated['preferred_area_id'],
                'preferred_times' => $validated['preferred_times'],
                'comment' => $validated['comment'] ?? null,
            ]);
            $app->status = VolunteerApplicationStatus::Pending;
            $app->save();

            $admins = User::where('role', UserRole::Admin->value)->get();
            Notification::send($admins, new EcoCityNotification(
                'Новая заявка волонтёра',
                "Поступила новая заявка №{$app->id} от {$app->full_name} ({$app->email}).",
                route('applications.index')
            ));

            $this->auditService->log('volunteer_application_submitted', 'VolunteerApplication', $app->id, null, [
                'email' => $app->email,
                'format' => $app->participation_format->value,
            ]);

            return $app;
        });

        return redirect()->route('volunteer.thanks')
            ->with('application_id', $application->id);
    }

    public function thanks(): View
    {
        return view('volunteer.thanks', [
            'applicationId' => session('application_id'),
        ]);
    }
}
