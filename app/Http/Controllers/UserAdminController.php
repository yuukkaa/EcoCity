<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\Admin\BlockUserRequest;
use App\Models\User;
use App\Services\AuditService;
use App\Services\TeamMembershipService;
use App\Support\DateTimeHelper;
use App\Support\PhoneHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserAdminController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly TeamMembershipService $teamMembershipService
    ) {}

    public function index(Request $request): View
    {
        $query = $this->filteredQuery($request);
        $users = $query->paginate(15)->withQueryString();

        return view('users.index', [
            'users' => $users,
            'search' => trim((string) $request->query('q', '')),
            'teamFilter' => (string) $request->query('team', ''),
            'statusFilter' => (string) $request->query('status', ''),
            'sort' => (string) $request->query('sort', 'created_at'),
            'dir' => (string) $request->query('dir', 'desc'),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $query = $this->filteredQuery($request);
        $filename = 'users_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'ID',
                'Имя',
                'Телефон',
                'Электронная почта',
                'Роль',
                'Команда',
                'Капитан',
                'Статус',
                'Дата регистрации',
            ], ';');

            foreach ($query->lazy(200) as $user) {
                $membership = $user->activeMembership;
                fputcsv($handle, [
                    $user->id,
                    $user->name,
                    $user->formattedPhone(),
                    $user->email,
                    $user->role->label(),
                    $membership?->team?->name ?? '—',
                    $membership?->is_captain ? 'Да' : 'Нет',
                    $user->is_blocked ? 'Заблокирован' : 'Активен',
                    DateTimeHelper::format($user->created_at),
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function block(BlockUserRequest $request, User $user): RedirectResponse
    {
        $admin = $request->user();
        $reason = $request->validated('reason');

        if ($user->isAdmin()) {
            return back()->with('error', __('ecocity.cannot_block_admin'));
        }

        try {
            DB::transaction(function () use ($user, $admin, $reason): void {
                $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

                if ($lockedUser->isAdmin()) {
                    throw new BusinessRuleException(__('ecocity.cannot_block_admin'));
                }

                $this->teamMembershipService->removeUserOnBlock($lockedUser, $admin);

                $lockedUser->is_blocked = true;
                $lockedUser->blocked_reason = $reason;
                $lockedUser->blocked_at = now();
                $lockedUser->save();

                $this->auditService->log('user_blocked', 'User', $lockedUser->id, [
                    'is_blocked' => false,
                ], [
                    'is_blocked' => true,
                    'blocked_reason' => $reason,
                ], $admin);
            });
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Пользователь {$user->name} заблокирован.");
    }

    public function unblock(Request $request, User $user): RedirectResponse
    {
        $admin = $request->user();

        $user->is_blocked = false;
        $user->blocked_reason = null;
        $user->blocked_at = null;
        $user->save();

        $this->auditService->log('user_unblocked', 'User', $user->id, [
            'is_blocked' => true,
        ], [
            'is_blocked' => false,
        ], $admin);

        return back()->with('success', "Пользователь {$user->name} разблокирован.");
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = User::query()->with('activeMembership.team');

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $normalizedPhone = PhoneHelper::normalize($search);
            $digits = preg_replace('/\D+/', '', $search);

            $query->where(function (Builder $q) use ($search, $normalizedPhone, $digits): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");

                if ($normalizedPhone !== null) {
                    $q->orWhere('phone', $normalizedPhone);
                } elseif ($digits !== null && strlen($digits) >= 3) {
                    $q->orWhere('phone', 'like', "%{$digits}%");
                }
            });
        }

        $teamFilter = (string) $request->query('team', '');
        if ($teamFilter === 'in_team') {
            $query->whereHas('activeMembership');
        } elseif ($teamFilter === 'no_team') {
            $query->whereDoesntHave('activeMembership');
        }

        $statusFilter = (string) $request->query('status', '');
        if ($statusFilter === 'active') {
            $query->where('is_blocked', false);
        } elseif ($statusFilter === 'blocked') {
            $query->where('is_blocked', true);
        }

        $sort = $request->query('sort', 'created_at');
        $dir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if ($sort === 'name') {
            $query->orderBy('name', $dir);
        } else {
            $query->orderBy('created_at', $dir);
        }

        return $query;
    }
}
