<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Http\Requests\Admin\BlockUserRequest;
use App\Models\User;
use App\Services\UserAdminService;
use App\Support\DateTimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserAdminController extends Controller
{
    public function __construct(
        private readonly UserAdminService $service,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('admin');

        $users = $this->service->filteredQuery($request)
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'filters' => [
                'q' => (string) $request->query('q', ''),
                'team_status' => (string) $request->query('team_status', ''),
                'account_status' => (string) $request->query('account_status', ''),
                'sort' => (string) $request->query('sort', 'created_at'),
                'dir' => (string) $request->query('dir', 'desc'),
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        Gate::authorize('admin');

        $query = $this->service->filteredQuery($request);

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Имя',
                'Телефон',
                'Электронная почта',
                'Роль',
                'Команда',
                'Статус',
                'Дата и время регистрации',
            ], ';');

            foreach ($query->lazy(200) as $user) {
                $teamLabel = 'Без команды';
                if ($user->activeMembership && $user->activeMembership->team) {
                    $teamLabel = $user->activeMembership->team->name
                        .($user->activeMembership->is_captain ? ' (Капитан)' : '');
                }

                fputcsv($handle, [
                    $user->name,
                    $user->formattedPhone(),
                    $user->email,
                    $user->role->label(),
                    $teamLabel,
                    $user->is_blocked ? 'Заблокирован' : 'Активен',
                    DateTimeHelper::format($user->created_at),
                ], ';');
            }

            fclose($handle);
        }, 'users.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function block(BlockUserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('admin');

        try {
            $this->service->block($user, $request->user(), $request->string('reason')->toString());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Пользователь '.$user->name.' заблокирован.');
    }

    public function unblock(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('admin');

        $this->service->unblock($user, $request->user());

        return back()->with('success', 'Пользователь '.$user->name.' разблокирован.');
    }
}
