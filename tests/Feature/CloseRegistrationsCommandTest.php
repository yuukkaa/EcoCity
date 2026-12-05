<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Team;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CloseRegistrationsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_close_registrations_command_closes_expired_events_and_is_idempotent(): void
    {
        $event3 = Event::where('title', 'Чистые улицы Старого города')->firstOrFail();
        $greenTeam = Team::where('name', 'Зелёный патруль')->firstOrFail();
        $event3->registration_ends_at = now()->subMinute();
        $event3->save();

        $this->artisan('events:close-registrations')
            ->expectsOutput('Обработано мероприятий: 1')
            ->assertExitCode(0);

        $this->assertSame(EventStatus::RegistrationClosed, $event3->fresh()->status);
        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event3->id,
            'team_id' => $greenTeam->id,
            'status' => RegistrationStatus::WaitlistExpired->value,
        ]);
        $this->assertDatabaseHas('event_status_histories', [
            'event_id' => $event3->id,
            'to_status' => EventStatus::RegistrationClosed->value,
            'is_system' => true,
        ]);

        $this->artisan('events:close-registrations')
            ->expectsOutput('Обработано мероприятий: 0')
            ->assertExitCode(0);
    }
}
