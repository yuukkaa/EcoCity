<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditAndUsersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_cannot_block_admin_or_captain_with_members(): void
    {
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $admin2 = User::where('email', 'admin2@ecocity.wsk')->firstOrFail();
        $capGreen = User::where('email', 'user01@ecocity.wsk')->firstOrFail();

        $this->actingAs($admin)->post("/users/{$admin2->id}/block", ['reason' => 'Тест блокировки'])
            ->assertSessionHas('error', __('ecocity.cannot_block_admin'));
        $this->assertFalse($admin2->fresh()->is_blocked);

        $this->actingAs($admin)->post("/users/{$capGreen->id}/block", ['reason' => 'Тест блокировки'])
            ->assertSessionHas('error', __('ecocity.captain_must_transfer_before_block'));
        $this->assertFalse($capGreen->fresh()->is_blocked);
    }

    public function test_admin_blocking_sole_captain_disbands_team(): void
    {
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $capSolo = User::where('email', 'user26@ecocity.wsk')->firstOrFail();
        $soloTeam = Team::where('name', 'Одиночка')->firstOrFail();

        $this->actingAs($admin)->post("/users/{$capSolo->id}/block", ['reason' => 'Нарушение правил'])
            ->assertSessionHas('success');

        $this->assertTrue($capSolo->fresh()->is_blocked);
        $this->assertTrue($soloTeam->fresh()->is_disbanded);
    }

    public function test_users_csv_export_and_audit_log_page(): void
    {
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();

        $csv = $this->actingAs($admin)->get('/users/export.csv');
        $csv->assertStatus(200);
        $csv->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($admin)->post('/users/unblock')->assertStatus(404);
        $this->actingAs($admin)->get('/audit')->assertStatus(200)->assertSee('Журнал аудита');
    }
}
