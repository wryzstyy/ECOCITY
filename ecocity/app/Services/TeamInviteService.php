<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TeamInviteService
{
    public function __construct(
        private readonly TeamMembershipService $membershipService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * @return array{invitation: TeamInvitation, raw_token: string}
     */
    public function createInvite(Team $team, User $captain): array
    {
        $rawToken = bin2hex(random_bytes(24)); // 48 символов (>= 40)
        $tokenHash = hash('sha256', $rawToken);
        $ttlHours = max(1, (int) config('ecocity.invite_ttl_hours', 72));
        $maxUses = max(1, (int) config('ecocity.invite_max_uses', 5));

        $invitation = TeamInvitation::query()->create([
            'team_id' => $team->id,
            'created_by' => $captain->id,
            'token_hash' => $tokenHash,
            'max_uses' => $maxUses,
            'uses_count' => 0,
            'expires_at' => now()->addHours($ttlHours),
        ]);

        $this->auditService->log(
            action: 'invite.created',
            actor: $captain,
            subject: $invitation,
            newValues: [
                'team_id' => $team->id,
                'max_uses' => $maxUses,
                'expires_at' => $invitation->expires_at->toIso8601String(),
            ],
        );

        return [
            'invitation' => $invitation,
            'raw_token' => $rawToken,
        ];
    }

    public function revokeInvite(TeamInvitation $invitation, User $captain): void
    {
        if ($invitation->revoked_at !== null) {
            return;
        }

        $invitation->revoked_at = now();
        $invitation->save();

        $this->auditService->log(
            action: 'invite.revoked',
            actor: $captain,
            subject: $invitation,
            newValues: ['team_id' => $invitation->team_id],
        );
    }

    public function findUsableByRawToken(string $rawToken): ?TeamInvitation
    {
        $hash = hash('sha256', $rawToken);

        $invitation = TeamInvitation::query()
            ->where('token_hash', $hash)
            ->with(['team.captainMembership.user'])
            ->first();

        if ($invitation === null || ! $invitation->isUsable()) {
            return null;
        }

        return $invitation;
    }

    public function acceptInvite(string $rawToken, User $user): Team
    {
        if ($user->isAdmin()) {
            throw new DomainException(__('ecocity.errors.admin_cannot_join_team'), statusCode: 403);
        }

        $hash = hash('sha256', $rawToken);

        return DB::transaction(function () use ($hash, $user): Team {
            /** @var TeamInvitation|null $invitation */
            $invitation = TeamInvitation::query()
                ->where('token_hash', $hash)
                ->lockForUpdate()
                ->first();

            if ($invitation === null) {
                throw new DomainException(__('ecocity.messages.invalid_invite'), statusCode: 404);
            }

            /** @var Team $team */
            $team = Team::query()
                ->whereKey($invitation->team_id)
                ->lockForUpdate()
                ->firstOrFail();

            $invitation->setRelation('team', $team);

            if (! $invitation->isUsable()) {
                throw new DomainException(__('ecocity.messages.invalid_invite'), statusCode: 404);
            }

            $this->membershipService->addUserToLockedTeam($team, $user);

            $invitation->uses_count++;
            $invitation->save();

            $this->auditService->log(
                action: 'invite.accepted',
                actor: $user,
                subject: $invitation,
                newValues: [
                    'team_id' => $team->id,
                    'uses_count' => $invitation->uses_count,
                ],
            );

            return $team;
        });
    }
}
