<?php

namespace App\Http\Middleware;

class SessionGuard
{
    public function handle($r, $next)
    {
        $u = $r->user();
        if ($u?->is_blocked) {
            auth()->logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();

            return redirect('/login')->withErrors(['email' => __('eco.blocked')]);
        }
        if ($u?->temporary && ! $r->is('profile/password', 'logout')) {
            return redirect('/profile/password');
        }

        return $next($r);
    }
}
