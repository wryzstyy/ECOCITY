<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class StatsService
{
    private const CACHE_KEY = 'ecocity.public_stats';

    /**
     * @return array{users: int, teams: int, completed_events: int, attended_volunteers: int}
     */
    public function getPublicStats(): array
    {
        $minutes = max(0, (int) config('ecocity.stats_cache_minutes', 10));

        if ($minutes === 0) {
            return $this->compute();
        }

        return Cache::remember(
            self::CACHE_KEY,
            now()->addMinutes($minutes),
            fn (): array => $this->compute(),
        );
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array{users: int, teams: int, completed_events: int, attended_volunteers: int}
     */
    private function compute(): array
    {
        $users = User::query()
            ->where('role', UserRole::User->value)
            ->where('is_blocked', false)
            ->count();

        $teams = Team::query()
            ->whereNull('disbanded_at')
            ->count();

        $completedEvents = Event::query()
            ->where('status', EventStatus::Completed->value)
            ->count();

        $attendedVolunteers = (int) DB::table('event_registration_participants as erp')
            ->join('event_registrations as er', 'er.id', '=', 'erp.event_registration_id')
            ->join('events as e', 'e.id', '=', 'er.event_id')
            ->where('e.status', EventStatus::Completed->value)
            ->where('er.status', RegistrationStatus::Confirmed->value)
            ->where('erp.attended', true)
            ->count();

        return [
            'users' => $users,
            'teams' => $teams,
            'completed_events' => $completedEvents,
            'attended_volunteers' => $attendedVolunteers,
        ];
    }
}
