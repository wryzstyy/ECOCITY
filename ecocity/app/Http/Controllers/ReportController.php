<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistrationParticipant;
use App\Services\ReportService;
use App\Support\DateTimeHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('admin');

        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $fromUtc = $dateFrom !== '' ? DateTimeHelper::parseFromDisplay($dateFrom.' 00:00') : null;
        $toUtc = $dateTo !== '' ? DateTimeHelper::parseFromDisplay($dateTo.' 23:59') : null;

        $summary = $this->reportService->directionSummary($fromUtc, $toUtc);
        $topVolunteers = $this->reportService->topVolunteers($fromUtc, $toUtc);

        $eventsQuery = Event::query()
            ->with('direction')
            ->withSum('confirmedRegistrations as occupied_seats', 'participants_count')
            ->orderByDesc('starts_at');

        if ($fromUtc !== null) {
            $eventsQuery->where('starts_at', '>=', $fromUtc);
        }
        if ($toUtc !== null) {
            $eventsQuery->where('starts_at', '<=', $toUtc);
        }

        $events = $eventsQuery->paginate(15)->withQueryString();

        return view('reports.index', [
            'summary' => $summary,
            'topVolunteers' => $topVolunteers,
            'events' => $events,
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function showEvent(Event $event): View
    {
        Gate::authorize('admin');

        return view('reports.event', $this->reportService->eventReport($event));
    }

    public function exportEventCsv(Event $event): StreamedResponse
    {
        Gate::authorize('admin');

        $query = EventRegistrationParticipant::query()
            ->whereHas('registration', function ($q) use ($event): void {
                $q->where('event_id', $event->id)
                    ->where('status', RegistrationStatus::Confirmed->value);
            })
            ->with(['registration.team', 'user'])
            ->orderBy('event_registration_id')
            ->orderBy('id');

        $filename = 'event-'.$event->id.'-report.csv';

        return response()->streamDownload(function () use ($query, $event): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Мероприятие',
                'Дата проведения',
                'Команда',
                'Участник',
                'Электронная почта',
                'Телефон',
                'Присутствие',
                'Дата отметки',
            ], ';');

            foreach ($query->lazy(200) as $part) {
                $attendanceLabel = match ($part->attended) {
                    true => 'Присутствовал',
                    false => 'Отсутствовал',
                    null => 'Не отмечено',
                };

                fputcsv($handle, [
                    $event->title,
                    DateTimeHelper::format($event->starts_at),
                    $part->registration?->team?->name ?? '—',
                    $part->user?->name ?? '—',
                    $part->user?->email ?? '—',
                    $part->user?->formattedPhone() ?? '—',
                    $attendanceLabel,
                    DateTimeHelper::format($part->attendance_marked_at),
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
