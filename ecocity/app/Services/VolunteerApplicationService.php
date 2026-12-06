<?php

namespace App\Services;

use App\Enums\ParticipationFormat;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Exceptions\DomainException;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\EcoCityNotification;
use App\Support\PhoneNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class VolunteerApplicationService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function submit(array $data, Request $request): ?VolunteerApplication
    {
        // Поле-ловушка для ботов: делаем вид, что заявка принята, но не сохраняем
        if (filled($data['website'] ?? null)) {
            return null;
        }

        $ip = (string) $request->ip();
        $limit = max(1, (int) config('ecocity.volunteer_form_rate_limit', 3));
        $rateKey = 'volunteer-form:'.$ip;

        if (RateLimiter::tooManyAttempts($rateKey, $limit)) {
            throw new TooManyRequestsHttpException(
                RateLimiter::availableIn($rateKey),
                'Превышено ограничение на отправку заявок волонтёра.'
            );
        }

        $email = mb_strtolower(trim((string) $data['email']), 'UTF-8');

        if (User::query()->where('email', $email)->exists()) {
            throw new DomainException(
                __('ecocity.volunteer.already_registered_email'),
                field: 'email',
            );
        }

        $hasPending = VolunteerApplication::query()
            ->where('email', $email)
            ->where('status', VolunteerApplicationStatus::Pending->value)
            ->exists();

        if ($hasPending) {
            throw new DomainException(
                __('ecocity.volunteer.pending_exists'),
                field: 'email',
            );
        }

        RateLimiter::hit($rateKey, 3600);

        return DB::transaction(function () use ($data, $email, $ip): VolunteerApplication {
            $format = ParticipationFormat::from((string) $data['participation_format']);
            $teamName = $format === ParticipationFormat::Team
                ? trim((string) ($data['team_name'] ?? ''))
                : null;

            $application = new VolunteerApplication([
                'full_name' => trim(preg_replace('/\s+/u', ' ', (string) $data['full_name']) ?? (string) $data['full_name']),
                'email' => $email,
                'phone' => (string) PhoneNormalizer::normalize((string) $data['phone']),
                'participation_format' => $format,
                'team_name' => $teamName !== '' ? $teamName : null,
                'direction_id' => (int) $data['direction_id'],
                'preferred_times' => array_values((array) $data['preferred_times']),
                'comment' => filled($data['comment'] ?? null) ? trim((string) $data['comment']) : null,
            ]);
            $application->status = VolunteerApplicationStatus::Pending;
            $application->save();

            $admins = User::query()->where('role', UserRole::Admin->value)->get();
            foreach ($admins as $admin) {
                $admin->notify(new EcoCityNotification(
                    title: 'Новая заявка волонтёра',
                    message: 'Поступила предварительная заявка №'.$application->id.' от '.$application->full_name.'.',
                    url: '/applications',
                ));
            }

            $this->auditService->log(
                action: 'volunteer_application.submitted',
                subject: $application,
                newValues: [
                    'email' => $application->email,
                    'format' => $application->participation_format->value,
                    'team_name' => $application->team_name,
                ],
                ipAddress: $ip,
            );

            return $application;
        });
    }
}
