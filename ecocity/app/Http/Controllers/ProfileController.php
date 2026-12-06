<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\EventRegistrationParticipant;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService,
    ) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $user->load(['activeMembership.team', 'volunteerApplication.direction']);

        $participations = EventRegistrationParticipant::query()
            ->where('user_id', $user->id)
            ->whereHas('registration', fn ($q) => $q->where('status', RegistrationStatus::Confirmed->value))
            ->with(['registration.event.direction', 'registration.team'])
            ->get();

        $upcomingParticipations = $participations
            ->filter(fn (EventRegistrationParticipant $p) => $p->registration?->event !== null
                && in_array($p->registration->event->status, [EventStatus::RegistrationOpen, EventStatus::RegistrationClosed], true))
            ->sortBy(fn (EventRegistrationParticipant $p) => $p->registration->event->starts_at?->timestamp ?? 0)
            ->values();

        $pastParticipations = $participations
            ->filter(fn (EventRegistrationParticipant $p) => $p->registration?->event?->status === EventStatus::Completed)
            ->sortByDesc(fn (EventRegistrationParticipant $p) => $p->registration->event->starts_at?->timestamp ?? 0)
            ->values();

        return view('profile.show', [
            'user' => $user,
            'upcomingParticipations' => $upcomingParticipations,
            'pastParticipations' => $pastParticipations,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $this->profileService->updateProfile($request->user(), $request->validated());

        return redirect()
            ->route('profile.show')
            ->with('success', 'Профиль успешно обновлён.');
    }

    public function showPasswordForm(Request $request): View
    {
        return view('profile.password', [
            'user' => $request->user(),
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $this->profileService->updatePassword(
            $request->user(),
            $request->string('password')->toString(),
            $request,
        );

        return redirect()
            ->route('profile.show')
            ->with('success', 'Пароль успешно изменён. Все остальные сессии завершены.');
    }
}
