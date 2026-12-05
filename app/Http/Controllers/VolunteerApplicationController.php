<?php

namespace App\Http\Controllers;

use App\Enums\JoinRequestStatus;
use App\Enums\ParticipationFormat;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Requests\Admin\RejectVolunteerApplicationRequest;
use App\Mail\VolunteerApprovedMail;
use App\Mail\VolunteerRejectedMail;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\EcoCityNotification;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VolunteerApplicationController extends Controller
{
    public function __construct(private readonly AuditService $auditService) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', VolunteerApplicationStatus::Pending->value);
        $search = trim((string) $request->query('q', ''));

        $query = VolunteerApplication::query()->with(['preferredArea', 'reviewer', 'createdUser']);

        if (in_array($status, [
            VolunteerApplicationStatus::Pending->value,
            VolunteerApplicationStatus::Approved->value,
            VolunteerApplicationStatus::Rejected->value,
        ], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status === VolunteerApplicationStatus::Pending->value) {
            $query->orderBy('created_at')->orderBy('id');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }

        $applications = $query->paginate(15)->withQueryString();

        return view('applications.index', [
            'applications' => $applications,
            'currentStatus' => $status,
            'search' => $search,
        ]);
    }

    public function approve(Request $request, VolunteerApplication $application): RedirectResponse
    {
        $admin = $request->user();
        $warning = null;

        try {
            $result = DB::transaction(function () use ($application, $admin, &$warning): array {
                $locked = VolunteerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== VolunteerApplicationStatus::Pending) {
                    throw new BusinessRuleException(__('ecocity.application_already_reviewed', ['id' => $locked->id]));
                }

                if (User::where('email', $locked->email)->exists()) {
                    throw new BusinessRuleException(__('ecocity.email_taken'));
                }

                if (User::where('phone', $locked->phone)->exists()) {
                    throw new BusinessRuleException(__('ecocity.phone_taken'));
                }

                $tempPassword = Str::password(12, letters: true, numbers: true, symbols: false);

                $user = new User([
                    'name' => $locked->full_name,
                    'email' => $locked->email,
                    'phone' => $locked->phone,
                    'password' => $tempPassword,
                    'must_change_password' => true,
                    'volunteer_preferences' => [
                        'preferred_area_id' => $locked->preferred_area_id,
                        'preferred_times' => $locked->preferred_times,
                        'participation_format' => $locked->participation_format->value,
                        'team_name' => $locked->team_name,
                    ],
                ]);
                $user->role = UserRole::User;
                $user->save();

                $locked->status = VolunteerApplicationStatus::Approved;
                $locked->reviewed_by = $admin->id;
                $locked->reviewed_at = now();
                $locked->created_user_id = $user->id;
                $locked->save();

                if ($locked->participation_format === ParticipationFormat::Team && filled($locked->team_name)) {
                    $normalized = Team::normalizeName($locked->team_name);
                    $team = Team::where('is_disbanded', false)
                        ->whereRaw('LOWER(REGEXP_REPLACE(TRIM(name), "[[:space:]]+", " ")) = ?', [$normalized])
                        ->first();

                    if ($team !== null) {
                        $joinRequest = TeamJoinRequest::create([
                            'team_id' => $team->id,
                            'user_id' => $user->id,
                            'status' => JoinRequestStatus::Pending,
                        ]);

                        $captain = $team->captainMembership()->with('user')->first()?->user;
                        if ($captain !== null) {
                            $captain->notify(new EcoCityNotification(
                                'Новая заявка на вступление в команду',
                                "Пользователь {$user->name} подал заявку на вступление в команду «{$team->name}».",
                                route('teams.show', $team)
                            ));
                        }
                    } else {
                        $warning = "Команда «{$locked->team_name}» не найдена, заявка на вступление не создана.";
                    }
                }

                $this->auditService->log('volunteer_application_approved', 'VolunteerApplication', $locked->id, [
                    'status' => VolunteerApplicationStatus::Pending->value,
                ], [
                    'status' => VolunteerApplicationStatus::Approved->value,
                    'created_user_id' => $user->id,
                ], $admin);

                return ['user' => $user, 'tempPassword' => $tempPassword];
            });
        } catch (BusinessRuleException $e) {
            return redirect()->route('applications.index')->with('error', $e->getMessage());
        }

        Mail::to($result['user']->email)->send(new VolunteerApprovedMail($result['user'], $result['tempPassword']));

        $redirect = redirect()->route('applications.index')
            ->with('success', "Заявка №{$application->id} одобрена. Создан пользователь {$result['user']->email}.");

        if ($warning !== null) {
            $redirect->with('warning', $warning);
        }

        return $redirect;
    }

    public function reject(RejectVolunteerApplicationRequest $request, VolunteerApplication $application): RedirectResponse
    {
        $admin = $request->user();
        $reason = $request->validated('rejection_reason');

        try {
            $locked = DB::transaction(function () use ($application, $admin, $reason): VolunteerApplication {
                $locked = VolunteerApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== VolunteerApplicationStatus::Pending) {
                    throw new BusinessRuleException(__('ecocity.application_already_reviewed', ['id' => $locked->id]));
                }

                $locked->status = VolunteerApplicationStatus::Rejected;
                $locked->rejection_reason = $reason;
                $locked->reviewed_by = $admin->id;
                $locked->reviewed_at = now();
                $locked->save();

                $this->auditService->log('volunteer_application_rejected', 'VolunteerApplication', $locked->id, [
                    'status' => VolunteerApplicationStatus::Pending->value,
                ], [
                    'status' => VolunteerApplicationStatus::Rejected->value,
                    'rejection_reason' => $reason,
                ], $admin);

                return $locked;
            });
        } catch (BusinessRuleException $e) {
            return redirect()->route('applications.index')->with('error', $e->getMessage());
        }

        Mail::to($locked->email)->send(new VolunteerRejectedMail($locked));

        return redirect()->route('applications.index')
            ->with('success', "Заявка №{$application->id} отклонена.");
    }
}
