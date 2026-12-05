<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_rejects_duplicate_email_case_insensitively(): void
    {
        $user = new User([
            'name' => 'Иван Петров',
            'email' => 'ivan@example.com',
            'phone' => '+77011234567',
            'password' => 'Pass1234',
        ]);
        $user->role = UserRole::User;
        $user->save();

        $response = $this->post('/register', [
            'name' => 'Другой Иван',
            'email' => '  IVAN@EXAMPLE.COM ',
            'phone' => '+77019998877',
            'password' => 'Pass1234',
            'password_confirmation' => 'Pass1234',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_phone_is_normalized_across_formats(): void
    {
        $formats = [
            '+7 (701) 123-45-61' => '+77011234561',
            '87011234562' => '+77011234562',
            '7 701 123 45 63' => '+77011234563',
            '+77011234564' => '+77011234564',
        ];

        $idx = 1;
        foreach ($formats as $input => $expected) {
            $response = $this->post('/register', [
                'name' => 'Тест Пользователь',
                'email' => "phone{$idx}@example.com",
                'phone' => $input,
                'password' => 'Pass1234',
                'password_confirmation' => 'Pass1234',
            ]);

            $response->assertRedirect('/teams');
            $this->assertDatabaseHas('users', [
                'email' => "phone{$idx}@example.com",
                'phone' => $expected,
            ]);
            $this->post('/logout');
            $idx++;
        }
    }

    public function test_blocked_user_cannot_login(): void
    {
        $user = new User([
            'name' => 'Заблокированный Пользователь',
            'email' => 'blocked@example.com',
            'phone' => '+77015554433',
            'password' => 'Pass1234',
        ]);
        $user->role = UserRole::User;
        $user->is_blocked = true;
        $user->blocked_reason = 'Нарушение правил';
        $user->save();

        $response = $this->post('/login', [
            'email' => 'blocked@example.com',
            'password' => 'Pass1234',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout_get_returns_405(): void
    {
        $this->get('/logout')->assertStatus(405);
    }
}
