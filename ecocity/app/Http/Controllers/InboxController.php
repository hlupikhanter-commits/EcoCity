<?php

namespace App\Http\Controllers;

use App\Http\Requests\Input;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class InboxController
{
    private function own()
    {
        return dbt('notices')->where('user_id', Auth::id());
    }

    public function index()
    {
        return view('inbox', ['items' => $this->own()->orderByDesc('id')->paginate(15)->withQueryString()]);
    }

    public function read($id = null)
    {
        Gate::authorize('self', Auth::id());
        DB::transaction(function () use ($id) {
            $q = $this->own();
            if ($id !== null) {
                abort_unless($q->where('id', $id)->exists(), 404);
            }
            $changed = $q->whereNull('read_at')->update(['read_at' => now()]);
            if (Auth::user()->admin()) {
                auditEco('read', 'notices', $id, [], ['count' => $changed]);
            }
        });

        return back()->with('ok', 'Уведомления прочитаны');
    }

    public function audit(Input $r)
    {
        $q = dbt('audits as a')->leftJoin('users as u', 'a.actor_id', '=', 'u.id')->select('a.*', 'u.name');
        if ($r->filled('actor')) {
            $r->actor ? $q->where('actor_id', $r->actor) : $q->whereNull('actor_id');
        }
        foreach (['action', 'entity'] as $k) {
            if ($r->filled($k)) {
                $q->where($k, $r->input($k));
            }
        }
        $items = periodEco($q, 'a.created_at')->orderByDesc('a.id')->paginate(25)->withQueryString();

        return view('audit', compact('items'));
    }
}
