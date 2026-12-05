<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TeamInviteService
{
    public function __construct(
        private readonly TeamMembershipService $membershipService,
        private readonly AuditService $auditService
    ) {}

    /**
     * Создаёт приглашение и возвращает открытый токен (показывается только один раз).
     */
    public function createInvite(Team $team, User $captain): string
    {
        if ($team->is_disbanded) {
            throw new BusinessRuleException('Нельзя создать приглашение для расформированной команды.');
        }

        $plainToken = bin2hex(random_bytes(24)); // 48 символов
        $ttlHours = max(1, (int) config('ecocity.invite_ttl_hours', 72));
        $maxUses = max(1, (int) config('ecocity.invite_max_uses', 5));

        $invite = TeamInvite::create([
            'team_id' => $team->id,
            'created_by' => $captain->id,
            'token_hash' => hash('sha256', $plainToken),
            'max_uses' => $maxUses,
            'uses_count' => 0,
            'expires_at' => now()->addHours($ttlHours),
        ]);

        $this->auditService->log('invite_created', 'TeamInvite', $invite->id, null, [
            'team_id' => $team->id,
            'max_uses' => $maxUses,
        ], $captain);

        return $plainToken;
    }

    public function revokeInvite(TeamInvite $invite, User $captain): void
    {
        if ($invite->revoked_at !== null) {
            return;
        }

        $invite->revoked_at = now();
        $invite->save();

        $this->auditService->log('invite_revoked', 'TeamInvite', $invite->id, null, [
            'team_id' => $invite->team_id,
        ], $captain);
    }

    public function findValidByToken(string $plainToken): TeamInvite
    {
        $hash = hash('sha256', $plainToken);

        $invite = TeamInvite::query()
            ->with(['team.captainMembership.user', 'team.activeMembers'])
            ->where('token_hash', $hash)
            ->first();

        if ($invite === null || ! $invite->isValid()) {
            throw new NotFoundHttpException(__('ecocity.invalid_invite'));
        }

        return $invite;
    }

    public function acceptInvite(string $plainToken, User $user): Team
    {
        if ($user->isAdmin()) {
            abort(403);
        }

        $hash = hash('sha256', $plainToken);

        return DB::transaction(function () use ($hash, $user): Team {
            $invite = TeamInvite::where('token_hash', $hash)->lockForUpdate()->first();
            if ($invite === null) {
                throw new NotFoundHttpException(__('ecocity.invalid_invite'));
            }

            $team = Team::whereKey($invite->team_id)->lockForUpdate()->first();
            if ($team === null || $team->is_disbanded || $invite->revoked_at !== null || $invite->expires_at->isPast() || $invite->uses_count >= $invite->max_uses) {
                throw new NotFoundHttpException(__('ecocity.invalid_invite'));
            }

            $this->membershipService->addUserToLockedTeam($team, $user);

            $invite->increment('uses_count');

            $this->auditService->log('invite_accepted', 'TeamInvite', $invite->id, null, [
                'team_id' => $team->id,
                'user_id' => $user->id,
                'uses_count' => $invite->uses_count,
            ], $user);

            return $team;
        });
    }
}
