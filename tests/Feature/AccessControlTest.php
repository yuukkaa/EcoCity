<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_regular_user_receives_403_on_admin_endpoints(): void
    {
        $user = User::where('email', 'user01@ecocity.wsk')->firstOrFail();
        $event1 = Event::where('title', 'Субботник в Центральном парке')->firstOrFail();

        $this->actingAs($user)->get('/events/new')->assertStatus(403);
        $this->actingAs($user)->get('/users')->assertStatus(403);
        $this->actingAs($user)->get('/audit')->assertStatus(403);
        $this->actingAs($user)->get('/reports')->assertStatus(403);
        $this->actingAs($user)->get('/applications')->assertStatus(403);
        $this->actingAs($user)->post("/events/{$event1->id}/status", ['status' => 'registration_closed'])->assertStatus(403);
    }

    public function test_regular_user_receives_404_when_opening_draft_event(): void
    {
        $user = User::where('email', 'user02@ecocity.wsk')->firstOrFail();
        $draft = Event::where('title', 'Озеленение школьного двора')->firstOrFail();

        $this->actingAs($user)->get("/events/{$draft->id}")->assertStatus(404);
        $this->get("/events/{$draft->id}")->assertStatus(404);
    }

    public function test_guest_is_redirected_to_login_from_protected_pages(): void
    {
        $this->get('/events/new')->assertRedirect('/login');
        $this->get('/teams')->assertRedirect('/login');
        $this->get('/profile')->assertRedirect('/login');
        $this->get('/users')->assertRedirect('/login');
    }

    public function test_admin_receives_403_on_team_creation_and_invites(): void
    {
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();

        $this->actingAs($admin)->get('/teams/new')->assertStatus(403);
        $this->actingAs($admin)->get('/invite/TESTINVITE0000000000000000000000000000001')->assertStatus(403);
    }
}
