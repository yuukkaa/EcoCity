<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActiveMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if ($user->is_blocked) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => __('ecocity.user_blocked')]);
        }

        if ($user->must_change_password) {
            $allowed = [
                'profile.password',
                'profile.password.update',
                'logout',
            ];

            if (! $request->routeIs($allowed)) {
                return redirect()->route('profile.password')
                    ->with('warning', 'Перед продолжением работы необходимо сменить временный пароль.');
            }
        }

        return $next($request);
    }
}
