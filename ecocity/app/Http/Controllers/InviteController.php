<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Services\TeamInviteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InviteController extends Controller
{
    public function __construct(
        private readonly TeamInviteService $inviteService,
    ) {}

    public function store(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('manage', $team);

        $created = $this->inviteService->createInvite($team, $request->user());
        $url = url('/invite/'.$created['raw_token']);

        return redirect()
            ->route('teams.show', $team)
            ->with('success', 'Ссылка-приглашение создана.')
            ->with('created_invite_url', $url);
    }

    public function revoke(Request $request, Team $team, TeamInvitation $invitation): RedirectResponse
    {
        Gate::authorize('manage', $team);

        if ($invitation->team_id !== $team->id) {
            abort(404);
        }

        $this->inviteService->revokeInvite($invitation, $request->user());

        return redirect()
            ->route('teams.show', $team)
            ->with('success', 'Приглашение отозвано.');
    }

    public function show(Request $request, string $token): View
    {
        $user = $request->user();
        if ($user !== null && $user->isAdmin()) {
            abort(403);
        }

        $invitation = $this->inviteService->findUsableByRawToken($token);
        if ($invitation === null) {
            abort(404, __('ecocity.messages.invalid_invite'));
        }

        if ($user === null) {
            $request->session()->put('url.intended', url('/invite/'.$token));
        }

        $team = $invitation->team;
        $team->loadCount('activeMemberships');

        return view('invites.show', [
            'invitation' => $invitation,
            'team' => $team,
            'token' => $token,
            'maxTeamSize' => (int) config('ecocity.max_team_size', 10),
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            abort(403);
        }

        try {
            $team = $this->inviteService->acceptInvite($token, $user);
        } catch (DomainException $e) {
            if ($e->statusCode === 404) {
                abort(404, $e->getMessage());
            }
            if ($e->statusCode === 403) {
                abort(403, $e->getMessage());
            }

            return redirect()
                ->route('invites.show', ['token' => $token])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('teams.show', $team)
            ->with('success', 'Вы успешно вступили в команду «'.$team->name.'» по приглашению.');
    }
}
