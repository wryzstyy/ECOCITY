<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Exceptions\DomainException;
use App\Http\Requests\Events\ExcludeRegistrationRequest;
use App\Http\Requests\Events\RegisterTeamForEventRequest;
use App\Http\Requests\Events\SaveAttendanceRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EventRegistrationController extends Controller
{
    public function __construct(
        private readonly EventRegistrationService $registrationService,
    ) {}

    public function store(RegisterTeamForEventRequest $request, Event $event): RedirectResponse
    {
        $user = $request->user();
        $membership = $user->activeMembership()->with('team')->first();

        if ($membership === null || $membership->team === null || ! $membership->is_captain) {
            abort(403, __('ecocity.errors.not_captain'));
        }

        try {
            $registration = $this->registrationService->registerTeam(
                event: $event,
                team: $membership->team,
                captain: $user,
                allowWaitlist: $request->boolean('waitlist'),
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('events.show', $event)
                ->with('error', $e->getMessage());
        }

        $msg = $registration->status === RegistrationStatus::Waitlisted
            ? 'Команда «'.$membership->team->name.'» поставлена в лист ожидания.'
            : 'Регистрация команды «'.$membership->team->name.'» подтверждена.';

        return redirect()
            ->route('events.show', $event)
            ->with('success', $msg);
    }

    public function cancel(Request $request, Event $event): RedirectResponse
    {
        $user = $request->user();
        $membership = $user->activeMembership()->with('team')->first();

        if ($membership === null || $membership->team === null || ! $membership->is_captain) {
            abort(403, __('ecocity.errors.not_captain'));
        }

        try {
            $this->registrationService->cancelByTeam($event, $membership->team, $user);
        } catch (DomainException $e) {
            return redirect()
                ->route('events.show', $event)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Регистрация команды отменена.');
    }

    public function exclude(ExcludeRegistrationRequest $request, Event $event, EventRegistration $registration): RedirectResponse
    {
        Gate::authorize('admin');

        if ($registration->event_id !== $event->id) {
            abort(404);
        }

        try {
            $this->registrationService->excludeByAdmin(
                event: $event,
                registration: $registration,
                admin: $request->user(),
                reason: $request->string('reason')->toString(),
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('events.show', $event)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Команда исключена из мероприятия.');
    }

    public function saveAttendance(SaveAttendanceRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('markAttendance', $event);

        /** @var list<int> $attended */
        $attended = array_map('intval', (array) $request->input('attended', []));

        try {
            $this->registrationService->saveAttendance($event, $attended, $request->user());
        } catch (DomainException $e) {
            return redirect()
                ->route('events.show', $event)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Отметки присутствия сохранены.');
    }
}
