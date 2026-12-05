<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\TeamInvite;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InviteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_expired_and_exhausted_invites_return_404(): void
    {
        $this->get('/invite/TESTINVITE0000000000000000000000000000002')->assertStatus(404);

        $invite = TeamInvite::where('token_hash', hash('sha256', 'TESTINVITE0000000000000000000000000000001'))->firstOrFail();
        $invite->uses_count = $invite->max_uses;
        $invite->save();

        $this->get('/invite/TESTINVITE0000000000000000000000000000001')->assertStatus(404);
    }

    public function test_guest_registering_via_invite_returns_to_invite_and_can_join_team(): void
    {
        $cleanShore = Team::where('name', 'Чистый берег')->firstOrFail();
        $inviteUrl = '/invite/TESTINVITE0000000000000000000000000000001';
        $this->get($inviteUrl)->assertStatus(200);
        $this->get('/register?intended='.urlencode($inviteUrl))->assertStatus(200);

        $registerResponse = $this->post('/register', [
            'name' => 'Новый Волонтёр',
            'email' => 'invitee@example.com',
            'phone' => '+77019991122',
            'password' => 'Pass1234',
            'password_confirmation' => 'Pass1234',
        ]);

        $registerResponse->assertRedirect($inviteUrl);

        $acceptResponse = $this->post($inviteUrl);
        $acceptResponse->assertRedirect("/teams/{$cleanShore->id}");
        $this->assertDatabaseHas('team_invites', [
            'token_hash' => hash('sha256', 'TESTINVITE0000000000000000000000000000001'),
            'uses_count' => 1,
        ]);
    }
}
