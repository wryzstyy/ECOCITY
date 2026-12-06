<?php

namespace App\Services;

use App\Enums\ParticipationFormat;
use App\Enums\TeamJoinRequestStatus;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Exceptions\DomainException;
use App\Mail\VolunteerApprovedMail;
use App\Mail\VolunteerRejectedMail;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Notifications\EcoCityNotification;
use App\Support\TeamNameNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class VolunteerApplicationAdminService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @return array{user: User, warning: ?string, joined_team: ?string}
     */
    public function approve(VolunteerApplication $application, User $admin): array
    {
        $tempPassword = $this->generateTemporaryPassword();

        $result = DB::transaction(function () use ($application, $admin, $tempPassword): array {
            /** @var VolunteerApplication $locked */
            $locked = VolunteerApplication::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== VolunteerApplicationStatus::Pending) {
                throw new DomainException(
                    __('ecocity.messages.volunteer_application_already_reviewed', ['id' => $locked->id])
                );
            }

            if (User::query()->where('email', $locked->email)->exists()) {
                throw new DomainException(__('ecocity.volunteer.email_exists_on_approve'));
            }

            if (User::query()->where('phone', $locked->phone)->exists()) {
                throw new DomainException('Невозможно одобрить заявку: пользователь с таким номером телефона уже зарегистрирован.');
            }

            $user = new User([
                'name' => $locked->full_name,
                'email' => $locked->email,
                'phone' => $locked->phone,
                'password' => Hash::make($tempPassword),
                'must_change_password' => true,
            ]);
            $user->role = UserRole::User;
            $user->save();

            $locked->status = VolunteerApplicationStatus::Approved;
            $locked->reviewed_by = $admin->id;
            $locked->reviewed_at = now();
            $locked->created_user_id = $user->id;
            $locked->save();

            $warning = null;
            $joinedTeamName = null;

            if ($locked->participation_format === ParticipationFormat::Team && filled($locked->team_name)) {
                $normalized = TeamNameNormalizer::normalize((string) $locked->team_name);
                $team = Team::query()
                    ->whereNull('disbanded_at')
                    ->where('normalized_name', $normalized)
                    ->with('captainMembership.user')
                    ->withCount('activeMemberships')
                    ->first();

                if ($team === null) {
                    $warning = __('ecocity.volunteer.team_not_found_warning', ['team' => $locked->team_name]);
                } elseif ($team->active_memberships_count >= (int) config('ecocity.max_team_size', 10)) {
                    $warning = 'Заявка одобрена, но команда «'.$team->name.'» уже заполнена — заявка на вступление не создана.';
                } else {
                    $joinRequest = new TeamJoinRequest([
                        'team_id' => $team->id,
                        'user_id' => $user->id,
                        'comment' => 'Автоматическая заявка при одобрении анкеты волонтёра №'.$locked->id,
                    ]);
                    $joinRequest->status = TeamJoinRequestStatus::Pending;
                    $joinRequest->save();

                    $joinedTeamName = $team->name;

                    $captain = $team->captainMembership?->user;
                    if ($captain !== null) {
                        $captain->notify(new EcoCityNotification(
                            title: 'Новая заявка в команду',
                            message: 'Пользователь '.$user->name.' подал заявку на вступление в команду «'.$team->name.'».',
                            url: '/teams/'.$team->id,
                        ));
                    }
                }
            }

            $this->auditService->log(
                action: 'volunteer_application.approved',
                actor: $admin,
                subject: $locked,
                oldValues: ['status' => VolunteerApplicationStatus::Pending->value],
                newValues: [
                    'status' => VolunteerApplicationStatus::Approved->value,
                    'created_user_id' => $user->id,
                    'joined_team' => $joinedTeamName,
                ],
            );

            return [
                'user' => $user,
                'warning' => $warning,
                'joined_team' => $joinedTeamName,
            ];
        });

        Mail::to($result['user']->email)->send(new VolunteerApprovedMail(
            user: $result['user'],
            temporaryPassword: $tempPassword,
            joinedTeamName: $result['joined_team'],
        ));

        return $result;
    }

    public function reject(VolunteerApplication $application, User $admin, string $reason): VolunteerApplication
    {
        $updated = DB::transaction(function () use ($application, $admin, $reason): VolunteerApplication {
            /** @var VolunteerApplication $locked */
            $locked = VolunteerApplication::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== VolunteerApplicationStatus::Pending) {
                throw new DomainException(
                    __('ecocity.messages.volunteer_application_already_reviewed', ['id' => $locked->id])
                );
            }

            $locked->status = VolunteerApplicationStatus::Rejected;
            $locked->rejection_reason = trim($reason);
            $locked->reviewed_by = $admin->id;
            $locked->reviewed_at = now();
            $locked->save();

            $this->auditService->log(
                action: 'volunteer_application.rejected',
                actor: $admin,
                subject: $locked,
                oldValues: ['status' => VolunteerApplicationStatus::Pending->value],
                newValues: [
                    'status' => VolunteerApplicationStatus::Rejected->value,
                    'rejection_reason' => $locked->rejection_reason,
                ],
            );

            return $locked;
        });

        Mail::to($updated->email)->send(new VolunteerRejectedMail($updated, (string) $updated->rejection_reason));

        return $updated;
    }

    private function generateTemporaryPassword(): string
    {
        $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
        $digits = '23456789';
        $all = $letters.$digits;

        $chars = [
            $letters[random_int(0, strlen($letters) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
        ];

        for ($i = 2; $i < 12; $i++) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        shuffle($chars);

        return implode('', $chars);
    }
}
