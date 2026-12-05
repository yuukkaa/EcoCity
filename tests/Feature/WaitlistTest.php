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

class WaitlistTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_cancelling_registration_promotes_fitting_waitlist_team_and_keeps_non_fitting_position(): void
    {
        $event3 = Event::where('title', 'Чистые улицы Старого города')->firstOrFail();
        $greenTeam = Team::where('name', 'Зелёный патруль')->firstOrFail();
        $leafFall = Team::where('name', 'Листопад')->firstOrFail();
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();

        // Сценарий 4 из Приложения В: капитан user13 отменяет Эко-десант на №3 -> Зелёный патруль подтверждён
        $capEco = User::where('email', 'user13@ecocity.wsk')->firstOrFail();
        $this->actingAs($capEco)->post("/events/{$event3->id}/cancel-registration")->assertSessionHas('success');

        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $event3->id,
            'team_id' => $greenTeam->id,
            'status' => RegistrationStatus::Confirmed->value,
        ]);
        $member = User::where('email', 'user02@ecocity.wsk')->firstOrFail();
        $this->assertTrue($member->notifications()->exists());

        // Проверка сохранения позиции неподходящей команды:
        // Мероприятие с лимитом 10: Чистый берег (7) подтверждён, Зелёный патруль (5) 1-й в очереди,
        // Городские садовники (2) подтверждены, Листопад (3) 2-й в очереди.
        // После отмены Городских садовников свободно 3 места -> Зелёный патруль (5) остаётся в очереди, Листопад (3) подтверждён.
        $ev = new Event([
            'title' => 'Тест очереди FIFO',
            'area_id' => $event3->area_id,
            'description' => str_repeat('Описание теста очереди ожидания. ', 4),
            'starts_at' => now()->addDays(20),
            'ends_at' => now()->addDays(20)->addHours(3),
            'location' => 'Астана',
            'max_participants' => 10,
            'registration_starts_at' => now()->subDay(),
            'registration_ends_at' => now()->addDays(15),
            'version' => 1,
            'created_by' => $admin->id,
        ]);
        $ev->status = EventStatus::RegistrationOpen;
        $ev->save();

        $capClean = User::where('email', 'user06@ecocity.wsk')->firstOrFail();
        $this->actingAs($capClean)->post("/events/{$ev->id}/register")->assertSessionHas('success');

        $capGreen = User::where('email', 'user01@ecocity.wsk')->firstOrFail();
        $this->actingAs($capGreen)->post("/events/{$ev->id}/waitlist")->assertSessionHas('success');

        $capGardeners = User::where('email', 'user24@ecocity.wsk')->firstOrFail();
        $this->actingAs($capGardeners)->post("/events/{$ev->id}/register")->assertSessionHas('success');

        $capLeaf = User::where('email', 'user21@ecocity.wsk')->firstOrFail();
        $this->actingAs($capLeaf)->post("/events/{$ev->id}/waitlist")->assertSessionHas('success');

        $this->actingAs($capGardeners)->post("/events/{$ev->id}/cancel-registration")->assertSessionHas('success');

        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $ev->id,
            'team_id' => $greenTeam->id,
            'status' => RegistrationStatus::Waitlisted->value,
        ]);
        $this->assertDatabaseHas('event_registrations', [
            'event_id' => $ev->id,
            'team_id' => $leafFall->id,
            'status' => RegistrationStatus::Confirmed->value,
        ]);
    }
}
