<?php

namespace App\Http\Controllers;

use App\Http\Requests\Input;
use App\Services\Stats;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SiteController
{
    public function home()
    {
        $events = Stats::events()->whereIn('e.status', ['open', 'closed'])->where('starts', '>', now())->orderByRaw("e.status='open' desc, starts,e.id")->limit(3)->get();
        $next = Stats::events()->where('mine.status', 'confirmed')->where('starts', '>', now())->orderBy('starts')->value('e.id');

        return view('home', compact('events', 'next'));
    }

    public function about()
    {
        $directions = dbt('directions as d')->leftJoin('events as e', fn ($j) => $j->on('e.direction_id', '=', 'd.id')->where('e.status', '!=', 'draft'))->groupBy('d.id')->get(['d.*', DB::raw('count(e.id) total')]);

        return view('about', compact('directions'));
    }

    public function events(Input $r)
    {
        $q = Stats::events();
        if (! Auth::user()?->admin()) {
            $q->where('e.status', '!=', 'draft');
        }
        if ($r->direction) {
            $q->where('direction_id', $r->direction);
        }
        if ($r->status) {
            $q->where('e.status', $r->status);
        }
        if ($r->q) {
            $q->where(fn ($x) => $x->where('e.name', 'like', "%{$r->q}%")->orWhere('address', 'like', "%{$r->q}%"));
        }
        if ($r->boolean('free')) {
            $q->whereRaw('capacity>coalesce(used,0)');
        }
        if ($r->sort === 'free') {
            $q->orderByDesc('free');
        } else {
            $q->orderByRaw('starts < ? asc, if(starts >= ?,starts,null) asc, starts desc', [now(), now()]);
        }
        $events = periodEco($q, 'starts')->orderBy('e.id')->paginate(9)->withQueryString();

        return view('events', compact('events'));
    }

    public function detail($id)
    {
        $e = Stats::events()->where('e.id', $id)->first() ?? abort(404);
        $admin = Auth::user()?->admin() ?? false;
        abort_if($e->status === 'draft' && ! Auth::user()?->admin(), 404);

        $regs = dbt('registrations as r')->join('teams as t', 't.id', '=', 'r.team_id')->where('event_id', $id)->orderBy('r.created_at')->orderBy('r.id')->get(['r.*', 't.name']);
        $people = dbt('participants as p')->whereIn('registration_id', $regs->pluck('id'))
            ->when($admin, fn ($q) => $q->join('users as u', 'p.user_id', '=', 'u.id'))
            ->get($admin ? ['p.*', 'u.name'] : ['p.registration_id', 'p.user_id'])->groupBy('registration_id');
        $history = $admin ? dbt('transitions as h')->leftJoin('users as u', 'actor_id', '=', 'u.id')->where('event_id', $id)->orderByDesc('h.id')->get(['h.*', 'u.name']) : collect();

        return view('detail', compact('e', 'regs', 'people', 'history'));
    }

    public function sitemap()
    {
        $links = array_fill_keys(['/', '/about', '/events', '/volunteer', '/login', '/register'], null);
        foreach (dbt('events')->where('status', '!=', 'draft')->get() as $e) {
            $links['/events/'.$e->id] = localdate($e->updated_at, 'c');
        }

        return response()->view('map', compact('links'))->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        return response("User-agent: *\n".collect(['teams', 'notifications', 'users', 'audit', 'reports', 'profile', 'applications', 'invite', 'events/new', 'events/*/edit', 'volunteer/thanks', 'logout'])->map(fn ($s) => "Disallow: /$s")->implode("\n")."\nSitemap: ".url('/sitemap.xml'))->header('Content-Type', 'text/plain');
    }
}
