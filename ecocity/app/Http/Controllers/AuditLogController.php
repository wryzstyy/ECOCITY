<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('admin');

        $query = AuditLog::query()->with('user');

        $userFilter = (string) $request->query('user', '');
        if ($userFilter === 'system') {
            $query->where('is_system', true);
        } elseif ($userFilter !== '' && ctype_digit($userFilter)) {
            $query->where('user_id', (int) $userFilter);
        }

        $subjectType = trim((string) $request->query('subject_type', ''));
        if ($subjectType !== '') {
            $query->where('subject_type', $subjectType);
        }

        $action = trim((string) $request->query('action', ''));
        if ($action !== '') {
            $query->where('action', 'like', '%'.$action.'%');
        }

        $dateFrom = (string) $request->query('date_from', '');
        if ($dateFrom !== '') {
            $parsedFrom = DateTimeHelper::parseFromDisplay($dateFrom.' 00:00');
            if ($parsedFrom !== null) {
                $query->where('created_at', '>=', $parsedFrom);
            }
        }

        $dateTo = (string) $request->query('date_to', '');
        if ($dateTo !== '') {
            $parsedTo = DateTimeHelper::parseFromDisplay($dateTo.' 23:59');
            if ($parsedTo !== null) {
                $query->where('created_at', '<=', $parsedTo);
            }
        }

        $logs = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString();

        $users = User::query()->orderBy('name')->get(['id', 'name', 'email']);
        $subjectTypes = AuditLog::query()
            ->whereNotNull('subject_type')
            ->distinct()
            ->orderBy('subject_type')
            ->pluck('subject_type');

        return view('audit.index', [
            'logs' => $logs,
            'users' => $users,
            'subjectTypes' => $subjectTypes,
            'filters' => [
                'user' => $userFilter,
                'subject_type' => $subjectType,
                'action' => $action,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }
}
