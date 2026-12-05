<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $userId = (string) $request->query('user_id', '');
        $entityType = trim((string) $request->query('entity_type', ''));
        $action = trim((string) $request->query('action', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $query = AuditLog::query()->with('user');

        if ($userId === 'system') {
            $query->whereNull('user_id');
        } elseif ($userId !== '') {
            $query->where('user_id', (int) $userId);
        }

        if ($entityType !== '') {
            $query->where('entity_type', $entityType);
        }

        if ($action !== '') {
            $query->where('action', $action);
        }

        if ($dateFrom !== '') {
            try {
                $fromUtc = Carbon::parse($dateFrom, DateTimeHelper::DISPLAY_TZ)->startOfDay()->utc();
                $query->where('created_at', '>=', $fromUtc);
            } catch (\Throwable) {
            }
        }

        if ($dateTo !== '') {
            try {
                $toUtc = Carbon::parse($dateTo, DateTimeHelper::DISPLAY_TZ)->endOfDay()->utc();
                $query->where('created_at', '<=', $toUtc);
            } catch (\Throwable) {
            }
        }

        $logs = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString();

        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        $entityTypes = AuditLog::query()->distinct()->orderBy('entity_type')->pluck('entity_type');
        $actions = AuditLog::query()->distinct()->orderBy('action')->pluck('action');

        return view('audit.index', [
            'logs' => $logs,
            'users' => $users,
            'entityTypes' => $entityTypes,
            'actions' => $actions,
            'filters' => [
                'user_id' => $userId,
                'entity_type' => $entityType,
                'action' => $action,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }
}
