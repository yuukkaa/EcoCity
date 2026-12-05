<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Mail\EventCancelledMail;
use App\Models\Area;
use App\Models\Event;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function invalidTransitionsProvider(): array
    {
        $cases = [];
        foreach (EventStatus::cases() as $from) {
            foreach (EventStatus::cases() as $to) {
                if (! $from->canTransitionTo($to)) {
                    $cases["{$from->value}_to_{$to->value}"] = [$from->value, $to->value];
                }
            }
        }

        return $cases;
    }

    #[DataProvider('invalidTransitionsProvider')]
    public function test_every_invalid_status_transition_is_rejected(string $fromValue, string $toValue): void
    {
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $area = Area::firstOrFail();

        $event = new Event([
            'title' => 'Тестовое мероприятие перехода',
            'area_id' => $area->id,
            'description' => str_repeat('Описание тестового мероприятия. ', 4),
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDays(2)->addHours(3),
            'location' => 'Астана',
            'max_participants' => 20,
            'registration_starts_at' => now()->subDays(5),
            'registration_ends_at' => now()->subDays(3),
            'version' => 1,
            'created_by' => $admin->id,
        ]);
        $event->status = EventStatus::from($fromValue);
        $event->save();

        $response = $this->actingAs($admin)->post("/events/{$event->id}/status", [
            'status' => $toValue,
            'cancellation_reason' => 'Тестовая причина отмены более 10 символов',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertSame($fromValue, $event->fresh()->status->value);
    }

    public function test_cannot_complete_event_before_ends_at(): void
    {
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $event = Event::where('title', 'Высадка деревьев в сквере Победы')->firstOrFail();

        $response = $this->actingAs($admin)->post("/events/{$event->id}/status", [
            'status' => EventStatus::Completed->value,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertSame(EventStatus::RegistrationClosed, $event->fresh()->status);
    }

    public function test_cancelling_event_updates_registrations_and_queues_emails(): void
    {
        Mail::fake();
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $event = Event::where('title', 'Субботник в Центральном парке')->firstOrFail();

        $response = $this->actingAs($admin)->post("/events/{$event->id}/status", [
            'status' => EventStatus::Cancelled->value,
            'cancellation_reason' => 'Сильный буран и перекрытие дорог в парке',
        ]);

        $response->assertRedirect("/events/{$event->id}");
        $response->assertSessionHas('success');

        $this->assertSame(EventStatus::Cancelled, $event->fresh()->status);
        $this->assertDatabaseMissing('event_registrations', [
            'event_id' => $event->id,
            'status' => RegistrationStatus::Confirmed->value,
        ]);
        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event->id,
            'status' => RegistrationStatus::CancelledByEvent->value,
        ]);

        Mail::assertQueued(EventCancelledMail::class, 12);
    }
}
