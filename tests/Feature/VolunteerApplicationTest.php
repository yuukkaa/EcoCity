<?php

namespace Tests\Feature;

use App\Enums\JoinRequestStatus;
use App\Enums\VolunteerApplicationStatus;
use App\Mail\VolunteerApprovedMail;
use App\Models\Team;
use App\Models\User;
use App\Models\VolunteerApplication;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VolunteerApplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_approving_volunteer_application_creates_user_sends_mail_and_creates_join_request(): void
    {
        Mail::fake();
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $leafTeam = Team::where('name', 'Листопад')->firstOrFail();

        $app = VolunteerApplication::where('team_name', 'Листопад')
            ->where('status', VolunteerApplicationStatus::Pending->value)
            ->firstOrFail();

        $response = $this->actingAs($admin)->post("/applications/{$app->id}/approve");

        $response->assertRedirect('/applications');
        $response->assertSessionHas('success');

        $newUser = User::where('email', $app->email)->first();
        $this->assertNotNull($newUser);
        $this->assertTrue($newUser->must_change_password);
        $this->assertSame(VolunteerApplicationStatus::Approved, $app->fresh()->status);

        Mail::assertSent(VolunteerApprovedMail::class, function (VolunteerApprovedMail $mail) use ($app): bool {
            return $mail->hasTo($app->email);
        });

        $this->assertDatabaseHas('team_join_requests', [
            'user_id' => $newUser->id,
            'team_id' => $leafTeam->id,
            'status' => JoinRequestStatus::Pending->value,
        ]);
    }
}
