<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountInput;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AccountController
{
    public function form()
    {
        return view('account');
    }

    public function submit(AccountInput $r)
    {
        $data = $r->validated();
        if ($r->is('login', 'register')) {
            Gate::authorize('visitor');
            if ($r->is('register')) {
                $data['password'] = Hash::make($data['password']);
                Auth::login(User::create($data));
                Cache::forget('stats');
            } else {
                $key = 'login:'.hash('sha256', $data['email'].'|'.$r->ip());
                ensureEco(! RateLimiter::tooManyAttempts($key, cfg('login_max_attempts')), __('eco.limit', ['seconds' => RateLimiter::availableIn($key)]), 'email');
                if (! Auth::attempt($r->only('email', 'password'), $r->boolean('remember'))) {
                    RateLimiter::hit($key, 60);
                    auditEco('login.failed', 'users', null, [], ['email' => $data['email']]);
                    $message = RateLimiter::tooManyAttempts($key, cfg('login_max_attempts'))
                        ? __('eco.limit', ['seconds' => RateLimiter::availableIn($key)])
                        : __('eco.login');
                    ensureEco(false, $message, 'email');
                }
                RateLimiter::clear($key);
                if (Auth::user()->is_blocked) {
                    auditEco('login.blocked', 'users', Auth::id());
                    Auth::logout();
                    ensureEco(false, __('eco.blocked'), 'email');
                }
            }
            $r->session()->regenerate();
            auditEco('login', 'users', Auth::id());

            return Auth::user()->temporary ? redirect('/profile/password') : redirect()->intended('/teams');
        }
        Gate::authorize('self', Auth::id());
        DB::transaction(function () use ($r, $data) {
            if ($r->is('profile/password')) {
                $data = ['password' => Hash::make($data['password']), 'temporary' => false, 'remember_token' => Str::random(60)];
                dbt('sessions')->where('user_id', Auth::id())->where('id', '!=', session()->getId())->delete();
            }
            changeEco('users', Auth::id(), $data);
        });

        return redirect('/profile')->with('ok', 'Изменения сохранены');
    }

    public function profile()
    {
        $my = dbt('participants as p')->join('registrations as r', 'p.registration_id', '=', 'r.id')->join('events as e', 'r.event_id', '=', 'e.id')->where('p.user_id', Auth::id())->where('r.status', 'confirmed')->where(fn ($q) => $q->where('e.status', 'done')->orWhere('e.starts', '>', now()))->orderBy('starts')->get(['e.*', 'p.present']);
        $pref = dbt('applications')->join('directions', 'direction_id', '=', 'directions.id')->where('user_id', Auth::id())->first(['applications.*', 'directions.name as area']);

        return view('account', compact('my', 'pref'));
    }

    public function logout()
    {
        Gate::authorize('self', Auth::id());
        auditEco('logout', 'users', Auth::id());
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect('/');
    }
}
