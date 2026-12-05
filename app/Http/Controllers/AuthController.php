<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly AuditService $auditService) {}

    public function showRegister(Request $request): View
    {
        if ($request->filled('intended') && str_starts_with((string) $request->query('intended'), '/')) {
            $request->session()->put('url.intended', $request->query('intended'));
        }

        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = new User([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
            'password' => $request->validated('password'),
        ]);
        $user->role = UserRole::User;
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        $this->auditService->log('user_registered', 'User', $user->id, null, [
            'name' => $user->name,
            'email' => $user->email,
        ], $user);

        return redirect()->intended(route('teams.index'))
            ->with('success', 'Добро пожаловать в EcoCity! Учётная запись успешно создана.');
    }

    public function showLogin(Request $request): View
    {
        if ($request->filled('intended') && str_starts_with((string) $request->query('intended'), '/')) {
            $request->session()->put('url.intended', $request->query('intended'));
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $email = $request->validated('email');
        $key = mb_strtolower($email, 'UTF-8').'|'.$request->ip();
        $maxAttempts = (int) config('ecocity.login_max_attempts', 5);

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($key);
            $this->auditService->log('login_throttled', 'User', null, null, ['email' => $email]);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => __('ecocity.login_throttled', ['seconds' => $seconds])]);
        }

        $user = User::where('email', $email)->first();

        if ($user === null || ! Hash::check($request->validated('password'), $user->password)) {
            RateLimiter::hit($key, 60);
            $this->auditService->log('login_failed', 'User', $user?->id, null, ['email' => $email]);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => __('ecocity.invalid_credentials')]);
        }

        if ($user->is_blocked) {
            $this->auditService->log('login_blocked', 'User', $user->id, null, ['email' => $email], $user);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => __('ecocity.user_blocked')]);
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $this->auditService->log('login_success', 'User', $user->id, null, null, $user);

        if ($user->must_change_password) {
            return redirect()->route('profile.password')
                ->with('warning', 'Перед началом работы смените временный пароль.');
        }

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user !== null) {
            $this->auditService->log('logout', 'User', $user->id, null, null, $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'Вы вышли из системы.');
    }
}
