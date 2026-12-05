<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Services\TeamInviteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeamInviteController extends Controller
{
    public function __construct(private readonly TeamInviteService $inviteService) {}

    public function store(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('manage', $team);

        try {
            $plainToken = $this->inviteService->createInvite($team, $request->user());
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $team)
            ->with('created_invite_url', route('invites.show', $plainToken));
    }

    public function revoke(Request $request, Team $team, TeamInvite $invite): RedirectResponse
    {
        $this->authorize('manage', $team);

        if ($invite->team_id !== $team->id) {
            abort(404);
        }

        $this->inviteService->revokeInvite($invite, $request->user());

        return back()->with('success', 'Приглашение отозвано.');
    }

    public function show(Request $request, string $token): View
    {
        if ($request->user()?->isAdmin()) {
            abort(403);
        }

        $invite = $this->inviteService->findValidByToken($token);

        return view('invites.show', [
            'invite' => $invite,
            'team' => $invite->team,
            'token' => $token,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        try {
            $team = $this->inviteService->acceptInvite($token, $request->user());
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('teams.show', $team)
            ->with('success', "Вы присоединились к команде «{$team->name}».");
    }
}
