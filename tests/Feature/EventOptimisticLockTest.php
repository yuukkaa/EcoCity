<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use App\Support\DateTimeHelper;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventOptimisticLockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_stale_version_does_not_overwrite_concurrent_event_update(): void
    {
        $admin1 = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $admin2 = User::where('email', 'admin2@ecocity.wsk')->firstOrFail();
        $event = Event::where('title', 'Чистые улицы Старого города')->firstOrFail();
        $initialVersion = $event->version;

        $payload1 = [
            'title' => 'Обновлённое первым администратором',
            'area_id' => $event->area_id,
            'description' => $event->description,
            'starts_at' => DateTimeHelper::toInput($event->starts_at),
            'ends_at' => DateTimeHelper::toInput($event->ends_at),
            'location' => $event->location,
            'max_participants' => $event->max_participants,
            'registration_starts_at' => DateTimeHelper::toInput($event->registration_starts_at),
            'registration_ends_at' => DateTimeHelper::toInput($event->registration_ends_at),
            'version' => $initialVersion,
        ];

        $payload2 = $payload1;
        $payload2['title'] = 'Перезапись вторым администратором';

        $this->actingAs($admin1)->put("/events/{$event->id}", $payload1)->assertRedirect("/events/{$event->id}");

        $response2 = $this->actingAs($admin2)->put("/events/{$event->id}", $payload2);
        $response2->assertRedirect();
        $response2->assertSessionHas('error', __('ecocity.optimistic_lock'));

        $this->assertSame('Обновлённое первым администратором', $event->fresh()->title);
    }
}
