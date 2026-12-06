<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\DomainException;
use App\Http\Requests\Events\ChangeEventStatusRequest;
use App\Http\Requests\Events\StoreEventRequest;
use App\Http\Requests\Events\UpdateEventRequest;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventService;
use App\Services\EventStatusService;
use App\Support\DateTimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    public function __construct(
        private readonly EventService $eventService,
        private readonly EventStatusService $statusService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user?->isAdmin() ?? false;

        $query = Event::query()
            ->with('direction')
            ->withSum('confirmedRegistrations as occupied_seats', 'participants_count');

        if (! $isAdmin) {
            $query->where('status', '!=', EventStatus::Draft->value);
        }

        $directionId = $request->query('direction');
        if (filled($directionId)) {
            $query->where('direction_id', (int) $directionId);
        }

        $status = (string) $request->query('status', '');
        if ($status !== '') {
            if (! $isAdmin && $status === EventStatus::Draft->value) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('status', $status);
            }
        }

        $dateFrom = (string) $request->query('date_from', '');
        if ($dateFrom !== '') {
            $parsedFrom = DateTimeHelper::parseFromDisplay($dateFrom.' 00:00');
            if ($parsedFrom !== null) {
                $query->where('starts_at', '>=', $parsedFrom);
            }
        }

        $dateTo = (string) $request->query('date_to', '');
        if ($dateTo !== '') {
            $parsedTo = DateTimeHelper::parseFromDisplay($dateTo.' 23:59');
            if ($parsedTo !== null) {
                $query->where('starts_at', '<=', $parsedTo);
            }
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', '%'.$search.'%')
                    ->orWhere('address', 'like', '%'.$search.'%');
            });
        }

        if ($request->boolean('only_free')) {
            $query->whereRaw(
                'events.max_participants > COALESCE((SELECT SUM(er.participants_count) FROM event_registrations er WHERE er.event_id = events.id AND er.status = ?), 0)',
                [RegistrationStatus::Confirmed->value]
            );
        }

        $sort = (string) $request->query('sort', 'date');
        if ($sort === 'free_seats') {
            $query->orderByRaw(
                '(events.max_participants - COALESCE((SELECT SUM(er.participants_count) FROM event_registrations er WHERE er.event_id = events.id AND er.status = ?), 0)) DESC',
                [RegistrationStatus::Confirmed->value]
            )->orderBy('starts_at');
        } else {
            $nowUtc = now()->format('Y-m-d H:i:s');
            $query->orderByRaw('CASE WHEN starts_at >= ? THEN 0 ELSE 1 END ASC', [$nowUtc])
                ->orderByRaw('CASE WHEN starts_at >= ? THEN UNIX_TIMESTAMP(starts_at) ELSE -UNIX_TIMESTAMP(starts_at) END ASC', [$nowUtc]);
        }

        $events = $query->paginate(9)->withQueryString();

        $captainRegistrations = collect();
        if ($user !== null && ! $isAdmin) {
            $membership = $user->activeMembership()->first();
            if ($membership !== null && $membership->is_captain) {
                $eventIds = $events->getCollection()->pluck('id')->all();
                if (! empty($eventIds)) {
                    $captainRegistrations = EventRegistration::query()
                        ->where('team_id', $membership->team_id)
                        ->whereIn('event_id', $eventIds)
                        ->orderByDesc('id')
                        ->get()
                        ->unique('event_id')
                        ->keyBy('event_id');
                }
            }
        }

        $directions = Direction::query()->orderBy('sort_order')->get();
        $visibleStatuses = $isAdmin
            ? EventStatus::cases()
            : array_values(array_filter(EventStatus::cases(), fn (EventStatus $s) => $s !== EventStatus::Draft));

        // Canonical без page=1
        $canonicalParams = $request->query();
        if (($canonicalParams['page'] ?? null) === '1') {
            unset($canonicalParams['page']);
        }
        $canonicalUrl = url('/events').(! empty($canonicalParams) ? '?'.http_build_query($canonicalParams) : '');

        return view('events.index', [
            'events' => $events,
            'directions' => $directions,
            'visibleStatuses' => $visibleStatuses,
            'captainRegistrations' => $captainRegistrations,
            'canonicalUrl' => $canonicalUrl,
            'filters' => [
                'direction' => (string) ($directionId ?? ''),
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'q' => $search,
                'only_free' => $request->boolean('only_free'),
                'sort' => $sort,
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Event::class);

        return view('events.create', [
            'directions' => Direction::query()->orderBy('sort_order')->get(),
            'minTeamSize' => (int) config('ecocity.min_team_size', 2),
        ]);
    }

    public function store(StoreEventRequest $request): RedirectResponse
    {
        Gate::authorize('create', Event::class);

        try {
            $event = $this->eventService->create(
                data: $request->validated(),
                image: $request->file('image'),
                admin: $request->user(),
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors([$e->field ?? 'image' => $e->getMessage()]);
        }

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Мероприятие «'.$event->title.'» создано в статусе «Черновик».');
    }

    public function show(Request $request, Event $event): View
    {
        $user = $request->user();
        if ($event->status === EventStatus::Draft && ($user === null || ! $user->isAdmin())) {
            abort(404);
        }

        $event->load([
            'direction',
            'confirmedRegistrations' => fn ($q) => $q->with('team')->orderBy('confirmed_at')->orderBy('id'),
        ]);
        $event->loadCount('waitlistedRegistrations');

        $isAdmin = $user?->isAdmin() ?? false;
        $team = null;
        $isCaptain = false;
        $teamActiveRegistration = null;
        $waitlistPosition = null;
        $userInSnapshot = false;
        $teamSize = 0;

        if ($user !== null && ! $isAdmin) {
            $membership = $user->activeMembership()->with('team')->first();
            if ($membership !== null && $membership->team !== null) {
                $team = $membership->team;
                $isCaptain = $membership->is_captain;
                $teamSize = $team->activeMemberships()->count();

                $teamActiveRegistration = EventRegistration::query()
                    ->where('event_id', $event->id)
                    ->where('team_id', $team->id)
                    ->whereIn('status', [
                        RegistrationStatus::Confirmed->value,
                        RegistrationStatus::Waitlisted->value,
                    ])
                    ->with('participants')
                    ->first();

                if ($teamActiveRegistration !== null) {
                    if ($teamActiveRegistration->status === RegistrationStatus::Confirmed) {
                        $userInSnapshot = $teamActiveRegistration->participants->contains('user_id', $user->id);
                    } elseif ($teamActiveRegistration->status === RegistrationStatus::Waitlisted) {
                        $waitlistIds = $event->waitlistedRegistrations()->pluck('id')->all();
                        $pos = array_search($teamActiveRegistration->id, $waitlistIds, true);
                        $waitlistPosition = $pos !== false ? $pos + 1 : null;
                    }
                }
            }
        }

        $allRegistrations = collect();
        $statusHistories = collect();
        if ($isAdmin) {
            $allRegistrations = $event->registrations()
                ->with(['team', 'participants.user'])
                ->orderByRaw("FIELD(status, 'confirmed', 'waitlisted', 'cancelled_by_team', 'excluded_by_admin', 'cancelled_event', 'waitlist_expired')")
                ->orderBy('waitlisted_at')
                ->orderBy('id')
                ->get();

            $statusHistories = $event->statusHistories()->with('actor')->get();
        }

        return view('events.show', [
            'event' => $event,
            'isAdmin' => $isAdmin,
            'team' => $team,
            'isCaptain' => $isCaptain,
            'teamSize' => $teamSize,
            'teamActiveRegistration' => $teamActiveRegistration,
            'waitlistPosition' => $waitlistPosition,
            'userInSnapshot' => $userInSnapshot,
            'allRegistrations' => $allRegistrations,
            'statusHistories' => $statusHistories,
            'allowedTransitions' => $event->status->allowedTransitions(),
            'minTeamSize' => (int) config('ecocity.min_team_size', 2),
        ]);
    }

    public function edit(Event $event): View
    {
        Gate::authorize('update', $event);

        return view('events.edit', [
            'event' => $event->load('direction'),
            'directions' => Direction::query()->orderBy('sort_order')->get(),
            'minTeamSize' => (int) config('ecocity.min_team_size', 2),
        ]);
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        try {
            $this->eventService->update(
                event: $event,
                data: $request->validated(),
                image: $request->file('image'),
                removeImage: $request->boolean('remove_image'),
                admin: $request->user(),
            );
        } catch (DomainException $e) {
            if ($e->field !== null) {
                return back()->withInput()->withErrors([$e->field => $e->getMessage()]);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Мероприятие обновлено.');
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        try {
            $this->eventService->delete($event, $request->user());
        } catch (DomainException $e) {
            return redirect()->route('events.show', $event)->with('error', $e->getMessage());
        }

        return redirect()
            ->route('events.index')
            ->with('success', 'Черновик мероприятия удалён.');
    }

    public function changeStatus(ChangeEventStatusRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('changeStatus', $event);

        $target = EventStatus::from($request->string('status')->toString());

        try {
            $this->statusService->changeStatus(
                event: $event,
                targetStatus: $target,
                actor: $request->user(),
                comment: $request->input('comment'),
                isSystem: false,
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('events.show', $event)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Статус мероприятия изменён на «'.$target->label().'».');
    }
}
