<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $lastActivity = $request->session()->get('last_activity_at');
        $expired = $lastActivity !== null && now()->timestamp - $lastActivity >= (int) config('session.lifetime') * 60;
        if ($user && (Auth::viaRemember() || $expired)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.',
            ]);
        }

        $user?->refreshLockIfExpired();

        if ($user && !$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.',
            ]);
        }

        if ($user) {
            $request->session()->put('last_activity_at', now()->timestamp);
        }

        return $next($request);
    }
}
