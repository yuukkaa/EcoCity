<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_registration_rejected_when_seats_insufficient_counted_by_people(): void
    {
        $captain = User::where('email', 'user06@ecocity.wsk')->firstOrFail();
        $cleanShore = Team::where('name', 'Чистый берег')->firstOrFail();
        $event3 = Event::where('title', 'Чистые улицы Старого города')->firstOrFail();

        $response = $this->actingAs($captain)->post("/events/{$event3->id}/register");

        $response->assertRedirect("/events/{$event3->id}");
        $response->assertSessionHas('offer_waitlist');
        $this->assertDatabaseMissing('event_registrations', [
            'event_id' => $event3->id,
            'team_id' => $cleanShore->id,
            'status' => RegistrationStatus::Confirmed->value,
        ]);
    }

    public function test_registration_on_overlapping_event_is_rejected(): void
    {
        $captain = User::where('email', 'user01@ecocity.wsk')->firstOrFail();
        $greenTeam = Team::where('name', 'Зелёный патруль')->firstOrFail();
        $event2 = Event::where('title', 'Очистка берега реки Есиль')->firstOrFail();

        $response = $this->actingAs($captain)->post("/events/{$event2->id}/register");

        $response->assertRedirect("/events/{$event2->id}");
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('event_registrations', [
            'event_id' => $event2->id,
            'team_id' => $greenTeam->id,
        ]);
    }

    public function test_team_smaller_than_min_team_size_is_rejected(): void
    {
        $captain = User::where('email', 'user26@ecocity.wsk')->firstOrFail();
        $soloTeam = Team::where('name', 'Одиночка')->firstOrFail();
        $event1 = Event::where('title', 'Субботник в Центральном парке')->firstOrFail();

        $response = $this->actingAs($captain)->post("/events/{$event1->id}/register");

        $response->assertRedirect("/events/{$event1->id}");
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('event_registrations', [
            'event_id' => $event1->id,
            'team_id' => $soloTeam->id,
        ]);
    }

    public function test_registration_rejected_after_registration_ends_even_if_status_still_open(): void
    {
        $captain = User::where('email', 'user21@ecocity.wsk')->firstOrFail();
        $leafTeam = Team::where('name', 'Листопад')->firstOrFail();
        $event = Event::where('title', 'Субботник в Центральном парке')->firstOrFail();
        $event->registration_ends_at = now()->subMinute();
        $event->save();

        $this->assertSame(EventStatus::RegistrationOpen, $event->status);

        $response = $this->actingAs($captain)->post("/events/{$event->id}/register");

        $response->assertRedirect("/events/{$event->id}");
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('event_registrations', [
            'event_id' => $event->id,
            'team_id' => $leafTeam->id,
        ]);
    }
}
