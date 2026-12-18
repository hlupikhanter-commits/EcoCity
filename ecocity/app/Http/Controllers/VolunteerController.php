<?php

namespace App\Http\Controllers;

use App\Http\Requests\Input;
use App\Http\Requests\VolunteerInput;
use App\Services\Review;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

class VolunteerController
{
    public function send(VolunteerInput $r)
    {
        Gate::authorize('visitor');
        try {
            return Cache::lock('volunteer-submit:'.$r->ip(), 15)->block(5, function () use ($r) {
                $key = 'applications:'.$r->ip();
                abort_if(RateLimiter::tooManyAttempts($key, cfg('volunteer_form_rate_limit')), 429);
                if ($r->filled('website')) {
                    return redirect('/volunteer/thanks')->with('number', random_int(100, 999));
                }
                $data = $r->safe()->except('consent');
                ensureEco(! dbt('applications')->where('pending_email', $data['email'])->exists(), 'Заявка с этим адресом уже на рассмотрении.', 'email');
                $data['times'] = json_encode($data['times']);
                $id = DB::transaction(function () use ($data) {
                    $id = dbt('applications')->insertGetId($data);
                    tell(dbt('users')->where('role', 'admin')->pluck('id'), 'Новая заявка волонтёра №'.$id);

                    return $id;
                });
                RateLimiter::hit($key, 3600);

                return redirect('/volunteer/thanks')->with('number', $id);
            });
        } catch (LockTimeoutException) {
            abort(429);
        }
    }

    public function index(Input $r)
    {
        $q = dbt('applications as a')->join('directions as d', 'a.direction_id', '=', 'd.id')->select('a.*', 'd.name as area');
        if ($status = $r->input('status', 'pending')) {
            $q->where('a.status', $status);
        }
        if ($r->q) {
            $q->where(fn ($x) => $x->where('a.name', 'like', "%{$r->q}%")->orWhere('email', 'like', "%{$r->q}%"));
        }

        return view('applications', ['items' => $q->orderBy('a.created_at')->orderBy('a.id')->paginate(15)->withQueryString()]);
    }

    public function review(VolunteerInput $r, $id, Review $review)
    {
        Gate::authorize('admin');

        return back()->with('ok', $review->process($id, $r->validated()));
    }
}
