<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Сводный отчёт по направлениям за выбранный период (агрегация SQL GROUP BY).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function directionSummary(?Carbon $fromUtc, ?Carbon $toUtc): Collection
    {
        $directions = Direction::query()->orderBy('sort_order')->get();

        // 1. Количество мероприятий по статусам (GROUP BY direction_id, status)
        $statusQuery = DB::table('events')
            ->select('direction_id', 'status', DB::raw('COUNT(*) as cnt'))
            ->groupBy('direction_id', 'status');

        if ($fromUtc !== null) {
            $statusQuery->where('starts_at', '>=', $fromUtc);
        }
        if ($toUtc !== null) {
            $statusQuery->where('starts_at', '<=', $toUtc);
        }

        $statusCounts = [];
        foreach ($statusQuery->get() as $row) {
            $statusCounts[(int) $row->direction_id][(string) $row->status] = (int) $row->cnt;
        }

        // 2. Уникальные команды и уникальные участники подтверждённых регистраций (GROUP BY direction_id)
        $teamsQuery = DB::table('event_registrations as er')
            ->join('events as e', 'e.id', '=', 'er.event_id')
            ->where('er.status', RegistrationStatus::Confirmed->value)
            ->select(
                'e.direction_id',
                DB::raw('COUNT(DISTINCT er.team_id) as unique_teams')
            )
            ->groupBy('e.direction_id');

        $participantsQuery = DB::table('event_registration_participants as erp')
            ->join('event_registrations as er', 'er.id', '=', 'erp.event_registration_id')
            ->join('events as e', 'e.id', '=', 'er.event_id')
            ->where('er.status', RegistrationStatus::Confirmed->value)
            ->select(
                'e.direction_id',
                DB::raw('COUNT(DISTINCT erp.user_id) as unique_participants')
            )
            ->groupBy('e.direction_id');

        if ($fromUtc !== null) {
            $teamsQuery->where('e.starts_at', '>=', $fromUtc);
            $participantsQuery->where('e.starts_at', '>=', $fromUtc);
        }
        if ($toUtc !== null) {
            $teamsQuery->where('e.starts_at', '<=', $toUtc);
            $participantsQuery->where('e.starts_at', '<=', $toUtc);
        }

        $uniqueTeamsMap = $teamsQuery->pluck('unique_teams', 'direction_id');
        $uniqueParticipantsMap = $participantsQuery->pluck('unique_participants', 'direction_id');

        // 3. Средняя заполняемость мероприятий в процентах (GROUP BY direction_id)
        $occSub = DB::table('event_registrations')
            ->select('event_id', DB::raw('SUM(participants_count) as occupied'))
            ->where('status', RegistrationStatus::Confirmed->value)
            ->groupBy('event_id');

        $occupancyQuery = DB::table('events as e')
            ->leftJoinSub($occSub, 'occ', 'occ.event_id', '=', 'e.id')
            ->where('e.status', '!=', EventStatus::Draft->value)
            ->select(
                'e.direction_id',
                DB::raw('ROUND(AVG((COALESCE(occ.occupied, 0) / e.max_participants) * 100), 1) as avg_occupancy')
            )
            ->groupBy('e.direction_id');

        if ($fromUtc !== null) {
            $occupancyQuery->where('e.starts_at', '>=', $fromUtc);
        }
        if ($toUtc !== null) {
            $occupancyQuery->where('e.starts_at', '<=', $toUtc);
        }

        $avgOccupancyMap = $occupancyQuery->pluck('avg_occupancy', 'direction_id');

        // 4. Процент присутствия на завершённых мероприятиях (GROUP BY direction_id)
        $attendanceQuery = DB::table('event_registration_participants as erp')
            ->join('event_registrations as er', 'er.id', '=', 'erp.event_registration_id')
            ->join('events as e', 'e.id', '=', 'er.event_id')
            ->where('e.status', EventStatus::Completed->value)
            ->where('er.status', RegistrationStatus::Confirmed->value)
            ->select(
                'e.direction_id',
                DB::raw('ROUND(SUM(CASE WHEN erp.attended = 1 THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(erp.id), 0), 1) as attendance_rate')
            )
            ->groupBy('e.direction_id');

        if ($fromUtc !== null) {
            $attendanceQuery->where('e.starts_at', '>=', $fromUtc);
        }
        if ($toUtc !== null) {
            $attendanceQuery->where('e.starts_at', '<=', $toUtc);
        }

        $attendanceRateMap = $attendanceQuery->pluck('attendance_rate', 'direction_id');

        return $directions->map(function (Direction $direction) use (
            $statusCounts,
            $uniqueTeamsMap,
            $uniqueParticipantsMap,
            $avgOccupancyMap,
            $attendanceRateMap,
        ): array {
            $counts = $statusCounts[$direction->id] ?? [];

            return [
                'direction' => $direction,
                'status_counts' => [
                    'draft' => $counts[EventStatus::Draft->value] ?? 0,
                    'registration_open' => $counts[EventStatus::RegistrationOpen->value] ?? 0,
                    'registration_closed' => $counts[EventStatus::RegistrationClosed->value] ?? 0,
                    'completed' => $counts[EventStatus::Completed->value] ?? 0,
                    'cancelled' => $counts[EventStatus::Cancelled->value] ?? 0,
                ],
                'total_events' => array_sum($counts),
                'unique_teams' => (int) ($uniqueTeamsMap[$direction->id] ?? 0),
                'unique_participants' => (int) ($uniqueParticipantsMap[$direction->id] ?? 0),
                'avg_occupancy' => isset($avgOccupancyMap[$direction->id]) ? (float) $avgOccupancyMap[$direction->id] : 0.0,
                'attendance_rate' => isset($attendanceRateMap[$direction->id]) ? (float) $attendanceRateMap[$direction->id] : null,
            ];
        });
    }

    /**
     * Топ-10 волонтёров по количеству посещённых мероприятий за период (SQL GROUP BY).
     *
     * @return Collection<int, object>
     */
    public function topVolunteers(?Carbon $fromUtc, ?Carbon $toUtc): Collection
    {
        $query = DB::table('event_registration_participants as erp')
            ->join('event_registrations as er', 'er.id', '=', 'erp.event_registration_id')
            ->join('events as e', 'e.id', '=', 'er.event_id')
            ->join('users as u', 'u.id', '=', 'erp.user_id')
            ->where('e.status', EventStatus::Completed->value)
            ->where('er.status', RegistrationStatus::Confirmed->value)
            ->where('erp.attended', true)
            ->select(
                'u.id',
                'u.name',
                'u.email',
                DB::raw('COUNT(DISTINCT e.id) as attended_events_count')
            )
            ->groupBy('u.id', 'u.name', 'u.email')
            ->orderByDesc('attended_events_count')
            ->orderBy('u.name')
            ->limit(10);

        if ($fromUtc !== null) {
            $query->where('e.starts_at', '>=', $fromUtc);
        }
        if ($toUtc !== null) {
            $query->where('e.starts_at', '<=', $toUtc);
        }

        return $query->get();
    }

    /**
     * Итоговые показатели для отчёта по конкретному мероприятию.
     *
     * @return array{event: Event, registrations: Collection, total_teams: int, total_participants: int, present_count: int, absent_count: int, unmarked_count: int, attendance_rate: ?float}
     */
    public function eventReport(Event $event): array
    {
        $event->load('direction');

        $registrations = $event->confirmedRegistrations()
            ->with(['team', 'participants.user'])
            ->orderBy('confirmed_at')
            ->orderBy('id')
            ->get();

        $totalParticipants = 0;
        $present = 0;
        $absent = 0;
        $unmarked = 0;

        foreach ($registrations as $reg) {
            foreach ($reg->participants as $part) {
                $totalParticipants++;
                if ($part->attended === true) {
                    $present++;
                } elseif ($part->attended === false) {
                    $absent++;
                } else {
                    $unmarked++;
                }
            }
        }

        $attendanceRate = $totalParticipants > 0
            ? round(($present / $totalParticipants) * 100, 1)
            : null;

        return [
            'event' => $event,
            'registrations' => $registrations,
            'total_teams' => $registrations->count(),
            'total_participants' => $totalParticipants,
            'present_count' => $present,
            'absent_count' => $absent,
            'unmarked_count' => $unmarked,
            'attendance_rate' => $attendanceRate,
        ];
    }
}
