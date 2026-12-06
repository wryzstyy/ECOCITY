<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function __construct(
        private readonly StatsService $statsService,
    ) {}

    public function home(Request $request): View
    {
        $openEvents = Event::query()
            ->with('direction')
            ->withSum('confirmedRegistrations as occupied_seats', 'participants_count')
            ->where('status', EventStatus::RegistrationOpen->value)
            ->orderBy('starts_at')
            ->limit(3)
            ->get();

        $upcomingEvents = $openEvents;

        if ($upcomingEvents->count() < 3) {
            $needed = 3 - $upcomingEvents->count();
            $closedFuture = Event::query()
                ->with('direction')
                ->withSum('confirmedRegistrations as occupied_seats', 'participants_count')
                ->where('status', EventStatus::RegistrationClosed->value)
                ->where('starts_at', '>', now())
                ->orderBy('starts_at')
                ->limit($needed)
                ->get();

            $upcomingEvents = $upcomingEvents->concat($closedFuture);
        }

        $cta = ['label' => 'Стать волонтёром', 'url' => '/volunteer'];
        $user = $request->user();

        if ($user !== null) {
            if ($user->isAdmin()) {
                $cta = ['label' => 'Перейти к мероприятиям', 'url' => '/events'];
            } else {
                $membership = $user->activeMembership()->with('team')->first();
                if ($membership === null || $membership->team === null) {
                    $cta = ['label' => 'Найти команду', 'url' => '/teams'];
                } else {
                    $nearestEvent = Event::query()
                        ->whereHas('registrations', function ($q) use ($membership): void {
                            $q->where('team_id', $membership->team_id)
                                ->where('status', RegistrationStatus::Confirmed->value);
                        })
                        ->whereIn('status', [EventStatus::RegistrationOpen->value, EventStatus::RegistrationClosed->value])
                        ->where('ends_at', '>=', now())
                        ->orderBy('starts_at')
                        ->first();

                    if ($nearestEvent !== null) {
                        $cta = [
                            'label' => 'Ближайшее мероприятие команды: '.$nearestEvent->title,
                            'url' => '/events/'.$nearestEvent->id,
                        ];
                    } else {
                        $cta = ['label' => 'Выбрать мероприятие', 'url' => '/events'];
                    }
                }
            }
        }

        return view('public.home', [
            'upcomingEvents' => $upcomingEvents,
            'stats' => $this->statsService->getPublicStats(),
            'cta' => $cta,
        ]);
    }

    public function about(): View
    {
        $directions = Direction::query()
            ->withCount([
                'events as published_events_count' => fn ($q) => $q->where('status', '!=', EventStatus::Draft->value),
            ])
            ->orderBy('sort_order')
            ->get();

        return view('public.about', [
            'directions' => $directions,
            'stats' => $this->statsService->getPublicStats(),
        ]);
    }
}
