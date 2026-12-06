<?php

namespace App\Http\Controllers;

use App\Enums\TeamJoinRequestStatus;
use App\Exceptions\DomainException;
use App\Http\Requests\Teams\RejectJoinRequestRequest;
use App\Http\Requests\Teams\StoreJoinRequestRequest;
use App\Http\Requests\Teams\StoreTeamRequest;
use App\Http\Requests\Teams\TransferCaptaincyRequest;
use App\Http\Requests\Teams\UpdateTeamRequest;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Services\TeamMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function __construct(
        private readonly TeamMembershipService $membershipService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Team::class);

        $user = $request->user();
        $maxTeamSize = (int) config('ecocity.max_team_size', 10);

        $query = Team::query()
            ->with(['captainMembership.user'])
            ->withCount(['activeMemberships', 'confirmedRegistrations']);

        $showDisbanded = $user->isAdmin() && $request->boolean('show_disbanded');
        if (! $showDisbanded) {
            $query->whereNull('disbanded_at');
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        if ($request->boolean('has_free_slots')) {
            $query->whereNull('disbanded_at')
                ->whereRaw('(SELECT COUNT(*) FROM team_memberships WHERE team_memberships.team_id = teams.id AND team_memberships.left_at IS NULL) < ?', [$maxTeamSize]);
        }

        $sort = (string) $request->query('sort', 'name');
        $dir = strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($sort === 'members') {
            $query->orderBy('active_memberships_count', $dir)->orderBy('name');
        } else {
            $query->orderBy('name', $dir);
        }

        $teams = $query->paginate(12)->withQueryString();
        $userMembership = $user->isAdmin() ? null : $user->activeMembership()->with('team')->first();

        return view('teams.index', [
            'teams' => $teams,
            'maxTeamSize' => $maxTeamSize,
            'userMembership' => $userMembership,
            'filters' => [
                'q' => $search,
                'has_free_slots' => $request->boolean('has_free_slots'),
                'show_disbanded' => $showDisbanded,
                'sort' => $sort,
                'dir' => $dir,
            ],
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        Gate::authorize('create', Team::class);

        $existing = $request->user()->activeMembership()->with('team')->first();
        if ($existing !== null && $existing->team !== null) {
            return redirect()
                ->route('teams.show', $existing->team)
                ->with('error', __('ecocity.messages.already_in_team', ['team' => $existing->team->name]));
        }

        return view('teams.create');
    }

    public function store(StoreTeamRequest $request): RedirectResponse
    {
        Gate::authorize('create', Team::class);

        try {
            $team = $this->membershipService->createTeam(
                creator: $request->user(),
                name: $request->string('name')->toString(),
                description: $request->input('description'),
            );
        } catch (DomainException $e) {
            if ($e->field !== null) {
                return back()->withInput()->withErrors([$e->field => $e->getMessage()]);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('teams.show', $team)
            ->with('success', 'Команда «'.$team->name.'» создана. Вы назначены капитаном.');
    }

    public function show(Request $request, Team $team): View
    {
        Gate::authorize('view', $team);

        $user = $request->user();
        $team->load([
            'captainMembership.user',
            'activeMemberships' => fn ($q) => $q->with('user')->orderByDesc('is_captain')->orderBy('joined_at'),
        ]);

        $isCaptain = $user->isCaptainOf($team);
        $isMember = $team->activeMemberships->contains('user_id', $user->id);
        $userHasAnyTeam = ! $user->isAdmin() && $user->activeMembership()->exists();

        $myPendingRequest = null;
        if (! $user->isAdmin() && ! $userHasAnyTeam && ! $team->isDisbanded()) {
            $myPendingRequest = TeamJoinRequest::query()
                ->where('team_id', $team->id)
                ->where('user_id', $user->id)
                ->where('status', TeamJoinRequestStatus::Pending->value)
                ->first();
        }

        $pendingRequests = $isCaptain
            ? $team->pendingJoinRequests()->with('user')->orderBy('created_at')->get()
            : collect();

        $invitations = $isCaptain
            ? $team->invitations()->orderByDesc('created_at')->get()
            : collect();

        $registrationsQuery = $team->registrations()
            ->with('event.direction')
            ->orderByDesc('created_at');

        if (! $user->isAdmin()) {
            $registrationsQuery->whereHas('event', fn ($q) => $q->where('status', '!=', 'draft'));
        }

        $registrations = $registrationsQuery->get();

        $membershipHistory = $user->isAdmin()
            ? $team->memberships()->with('user')->orderByDesc('joined_at')->get()
            : collect();

        return view('teams.show', [
            'team' => $team,
            'isCaptain' => $isCaptain,
            'isMember' => $isMember,
            'userHasAnyTeam' => $userHasAnyTeam,
            'myPendingRequest' => $myPendingRequest,
            'pendingRequests' => $pendingRequests,
            'invitations' => $invitations,
            'registrations' => $registrations,
            'membershipHistory' => $membershipHistory,
            'maxTeamSize' => (int) config('ecocity.max_team_size', 10),
        ]);
    }

    public function edit(Team $team): View
    {
        Gate::authorize('update', $team);

        return view('teams.edit', [
            'team' => $team,
        ]);
    }

    public function update(UpdateTeamRequest $request, Team $team): RedirectResponse
    {
        Gate::authorize('update', $team);

        try {
            $this->membershipService->updateTeam(
                team: $team,
                captain: $request->user(),
                name: $request->string('name')->toString(),
                description: $request->input('description'),
            );
        } catch (DomainException $e) {
            if ($e->field !== null) {
                return back()->withInput()->withErrors([$e->field => $e->getMessage()]);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('teams.show', $team)
            ->with('success', 'Данные команды обновлены.');
    }

    public function apply(StoreJoinRequestRequest $request, Team $team): RedirectResponse
    {
        Gate::authorize('apply', $team);

        try {
            $this->membershipService->applyToTeam(
                team: $team,
                user: $request->user(),
                comment: $request->input('comment'),
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('teams.show', $team)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('teams.show', $team)
            ->with('success', 'Заявка на вступление в команду «'.$team->name.'» отправлена капитану.');
    }

    public function withdrawRequest(Request $request, Team $team, TeamJoinRequest $joinRequest): RedirectResponse
    {
        if ($joinRequest->team_id !== $team->id || $joinRequest->user_id !== $request->user()->id) {
            abort(403);
        }

        try {
            $this->membershipService->withdrawJoinRequest($joinRequest, $request->user());
        } catch (DomainException $e) {
            return redirect()->route('teams.show', $team)->with('error', $e->getMessage());
        }

        return redirect()
            ->route('teams.show', $team)
            ->with('success', 'Заявка отозвана.');
    }

    public function approveRequest(Request $request, Team $team, TeamJoinRequest $joinRequest): RedirectResponse
    {
        Gate::authorize('manage', $team);

        if ($joinRequest->team_id !== $team->id) {
            abort(404);
        }

        try {
            $this->membershipService->approveJoinRequest($joinRequest, $request->user());
        } catch (DomainException $e) {
            return redirect()
                ->route('teams.show', $team)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('teams.show', $team)
            ->with('success', 'Заявка одобрена, участник добавлен в команду.');
    }

    public function rejectRequest(RejectJoinRequestRequest $request, Team $team, TeamJoinRequest $joinRequest): RedirectResponse
    {
        Gate::authorize('manage', $team);

        if ($joinRequest->team_id !== $team->id) {
            abort(404);
        }

        try {
            $this->membershipService->rejectJoinRequest($joinRequest, $request->user(), $request->input('comment'));
        } catch (DomainException $e) {
            return redirect()
                ->route('teams.show', $team)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('teams.show', $team)
            ->with('success', 'Заявка отклонена.');
    }

    public function kick(Request $request, Team $team, User $member): RedirectResponse
    {
        $actor = $request->user();
        $isAdmin = $actor->isAdmin();

        if (! $isAdmin) {
            Gate::authorize('manage', $team);
        }

        try {
            $this->membershipService->kickMember($team, $actor, $member, $isAdmin);
        } catch (DomainException $e) {
            return redirect()
                ->route('teams.show', $team)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('teams.show', $team)
            ->with('success', 'Участник '.$member->name.' исключён из команды.');
    }

    public function leave(Request $request, Team $team): RedirectResponse
    {
        Gate::authorize('leave', $team);

        try {
            $disbanded = $this->membershipService->leaveTeam($team, $request->user());
        } catch (DomainException $e) {
            return redirect()
                ->route('teams.show', $team)
                ->with('error', $e->getMessage());
        }

        if ($disbanded) {
            return redirect()
                ->route('teams.index')
                ->with('success', 'Вы покинули команду «'.$team->name.'». Команда расформирована.');
        }

        return redirect()
            ->route('teams.index')
            ->with('success', 'Вы покинули команду «'.$team->name.'».');
    }

    public function transferCaptaincy(TransferCaptaincyRequest $request, Team $team): RedirectResponse
    {
        Gate::authorize('manage', $team);

        $newCaptain = User::query()->findOrFail($request->integer('new_captain_id'));

        try {
            $this->membershipService->transferCaptaincy(
                team: $team,
                captain: $request->user(),
                newCaptain: $newCaptain,
                currentPassword: $request->string('current_password')->toString(),
            );
        } catch (DomainException $e) {
            if ($e->field !== null) {
                return redirect()->route('teams.show', $team)->withErrors([$e->field => $e->getMessage()]);
            }

            return redirect()->route('teams.show', $team)->with('error', $e->getMessage());
        }

        return redirect()
            ->route('teams.show', $team)
            ->with('success', 'Права капитана переданы пользователю '.$newCaptain->name.'.');
    }
}
