<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class PublicAndReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_sees_7_published_events_and_no_draft(): void
    {
        $response = $this->get('/events');
        $response->assertStatus(200);
        $response->assertSee('Субботник в Центральном парке');
        $response->assertDontSee('Озеленение школьного двора');
    }

    public function test_late_joiner_user05_is_absent_from_completed_event_history(): void
    {
        $user05 = User::where('email', 'user05@ecocity.wsk')->firstOrFail();

        $response = $this->actingAs($user05)->get('/profile');
        $response->assertStatus(200);
        $response->assertDontSee('Весенняя уборка набережной');
    }

    public function test_changing_min_team_size_config_immediately_blocks_registration(): void
    {
        Config::set('ecocity.min_team_size', 4);
        $capLeaf = User::where('email', 'user21@ecocity.wsk')->firstOrFail();
        $event2 = Event::where('title', 'Очистка берега реки Есиль')->firstOrFail();

        $response = $this->actingAs($capLeaf)->post("/events/{$event2->id}/register");
        $response->assertRedirect("/events/{$event2->id}");
        $response->assertSessionHas('error', __('ecocity.min_team_size', ['min' => 4]));
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $user01 = User::where('email', 'user01@ecocity.wsk')->firstOrFail();
        $user02 = User::where('email', 'user02@ecocity.wsk')->firstOrFail();
        $notification = $user01->notifications()->firstOrFail();

        $this->actingAs($user02)->post("/notifications/{$notification->id}/read")->assertStatus(404);
    }

    public function test_admin_can_view_reports_and_export_csv(): void
    {
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $event5 = Event::where('title', 'Весенняя уборка набережной')->firstOrFail();

        $this->actingAs($admin)->get('/reports')->assertStatus(200)->assertSee('Сводный отчёт по направлениям');
        $this->actingAs($admin)->get("/reports/events/{$event5->id}")->assertStatus(200)->assertSee('Весенняя уборка набережной');

        $csv = $this->actingAs($admin)->get("/reports/events/{$event5->id}.csv");
        $csv->assertStatus(200);
        $csv->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_sitemap_excludes_draft_events(): void
    {
        $event1 = Event::where('title', 'Субботник в Центральном парке')->firstOrFail();
        $draft = Event::where('title', 'Озеленение школьного двора')->firstOrFail();

        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);
        $response->assertDontSee("/events/{$draft->id}");
        $response->assertSee("/events/{$event1->id}");
    }
}
