<?php

namespace Tests\Feature;

use App\Enums\JoinRequestStatus;
use App\Models\Event;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamMembershipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_approving_join_request_exceeding_event_limit_is_rolled_back(): void
    {
        $event1 = Event::where('title', 'Субботник в Центральном парке')->firstOrFail();
        $event1->max_participants = 12;
        $event1->save();

        $greenTeam = Team::where('name', 'Зелёный патруль')->firstOrFail();
        $ecoTeam = Team::where('name', 'Эко-десант')->firstOrFail();
        $capGreen = User::where('email', 'user01@ecocity.wsk')->firstOrFail();
        $user28 = User::where('email', 'user28@ecocity.wsk')->firstOrFail();
        $reqToGreen = TeamJoinRequest::where('team_id', $greenTeam->id)->where('user_id', $user28->id)->firstOrFail();

        $response = $this->actingAs($capGreen)->post("/team-requests/{$reqToGreen->id}/approve");

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertSame(JoinRequestStatus::Pending, $reqToGreen->fresh()->status);
        $this->assertDatabaseHas('team_join_requests', [
            'user_id' => $user28->id,
            'team_id' => $ecoTeam->id,
            'status' => JoinRequestStatus::Pending->value,
        ]);
        $this->assertDatabaseMissing('team_members', [
            'team_id' => $greenTeam->id,
            'user_id' => $user28->id,
            'left_at' => null,
        ]);
    }

    public function test_leaving_or_approving_in_team_with_closed_event_registration_is_blocked(): void
    {
        $leafTeam = Team::where('name', 'Листопад')->firstOrFail();
        $capLeaf = User::where('email', 'user21@ecocity.wsk')->firstOrFail();
        $user27 = User::where('email', 'user27@ecocity.wsk')->firstOrFail();
        $reqToLeaf = TeamJoinRequest::where('team_id', $leafTeam->id)->where('user_id', $user27->id)->firstOrFail();

        $this->actingAs($capLeaf)->post("/team-requests/{$reqToLeaf->id}/approve")->assertSessionHas('error');
        $this->assertSame(JoinRequestStatus::Pending, $reqToLeaf->fresh()->status);

        $user22 = User::where('email', 'user22@ecocity.wsk')->firstOrFail();
        $this->actingAs($user22)->post("/teams/{$leafTeam->id}/leave")->assertSessionHas('error');
        $this->assertDatabaseHas('team_members', [
            'team_id' => $leafTeam->id,
            'user_id' => $user22->id,
            'left_at' => null,
        ]);
    }

    public function test_captain_cannot_leave_with_other_members_and_sole_captain_disbands_team(): void
    {
        $greenTeam = Team::where('name', 'Зелёный патруль')->firstOrFail();
        $soloTeam = Team::where('name', 'Одиночка')->firstOrFail();

        $capGreen = User::where('email', 'user01@ecocity.wsk')->firstOrFail();
        $this->actingAs($capGreen)->post("/teams/{$greenTeam->id}/leave")->assertSessionHas('error');
        $this->assertFalse($greenTeam->fresh()->is_disbanded);

        $capSolo = User::where('email', 'user26@ecocity.wsk')->firstOrFail();
        $this->actingAs($capSolo)->post("/teams/{$soloTeam->id}/leave")->assertRedirect('/teams');
        $this->assertTrue($soloTeam->fresh()->is_disbanded);
    }

    public function test_joining_team_cancels_other_pending_join_requests(): void
    {
        $greenTeam = Team::where('name', 'Зелёный патруль')->firstOrFail();
        $ecoTeam = Team::where('name', 'Эко-десант')->firstOrFail();
        $event1 = Event::where('title', 'Субботник в Центральном парке')->firstOrFail();
        $event3 = Event::where('title', 'Чистые улицы Старого города')->firstOrFail();

        $capGreen = User::where('email', 'user01@ecocity.wsk')->firstOrFail();
        $user28 = User::where('email', 'user28@ecocity.wsk')->firstOrFail();
        $reqToGreen = TeamJoinRequest::where('team_id', $greenTeam->id)->where('user_id', $user28->id)->firstOrFail();

        $this->actingAs($capGreen)->post("/team-requests/{$reqToGreen->id}/approve")->assertSessionHas('success');

        $this->assertSame(JoinRequestStatus::Approved, $reqToGreen->fresh()->status);
        $this->assertDatabaseHas('team_join_requests', [
            'team_id' => $ecoTeam->id,
            'user_id' => $user28->id,
            'status' => JoinRequestStatus::Cancelled->value,
        ]);
        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event1->id,
            'team_id' => $greenTeam->id,
            'team_size' => 6,
        ]);
        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event3->id,
            'team_id' => $greenTeam->id,
            'team_size' => 6,
        ]);
    }
}
