<?php

namespace App\Http\Controllers;

use App\Http\Requests\Input;
use App\Http\Requests\TeamInput;
use App\Services\Membership;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TeamController
{
    public function index(Input $r)
    {
        $q = dbt('teams as t')->join('users as u', 'u.id', '=', 't.captain_id')->selectRaw("t.*,u.name captain,(select count(*) from memberships where team_id=t.id and ended is null) size,(select count(*) from registrations where team_id=t.id and status='confirmed') total");
        if (! Auth::user()->admin() || ! $r->boolean('ended')) {
            $q->whereNull('t.ended');
        }
        if ($r->q) {
            $q->where('t.name', 'like', "%{$r->q}%");
        }
        if ($r->boolean('free')) {
            $q->having('size', '<', cfg('max_team_size'));
        }
        if ($r->sort === 'size') {
            $q->orderByDesc('size');
        }

        return view('teams', ['items' => $q->orderBy('t.name')->paginate(12)->withQueryString()]);
    }

    public function show($id)
    {
        $t = rowBy('teams', $id);
        $user = Auth::user();
        abort_if($t->ended && ! $user->admin(), 404);
        $cap = rowBy('users', $t->captain_id);
        $history = dbt('memberships as m')->join('users as u', 'u.id', '=', 'm.user_id')->where('m.team_id', $id)->orderBy('joined')->get(['m.*', 'u.name']);
        $pending = dbt('requests as r')->join('users as u', 'r.user_id', '=', 'u.id')->where('r.team_id', $id)->where('r.status', 'pending')->get(['r.*', 'u.name']);
        $regs = dbt('registrations as r')->join('events as e', 'event_id', '=', 'e.id')->where('r.team_id', $id)->when(! $user->admin(), fn ($q) => $q->whereNotNull('active_team'))->get(['r.*', 'e.name']);

        return view('team', compact('t', 'user', 'cap', 'history', 'pending', 'regs'));
    }

    public function form($id = null)
    {
        abort_if(! $id && Auth::user()->team(), 403);

        return view('team-form', ['t' => $id !== null ? rowBy('teams', $id) : null]);
    }

    public function save(TeamInput $r, $id = null)
    {
        $id = DB::transaction(function () use ($r, $id) {
            if ($id !== null) {
                $locked = rowBy('teams', $id, true);
                abort_unless(! $locked->ended && $locked->captain_id === Auth::id(), 403);
                Gate::authorize('captain', (int) $id);
                changeEco('teams', $id, $r->validated());
            } else {
                Gate::authorize('member');
                $id = addEco('teams', $r->validated() + ['captain_id' => Auth::id()]);
                Membership::join(rowBy('teams', $id), Auth::id());
            }

            return $id;
        }, 3);

        return redirect('/teams/'.$id)->with('ok', 'Команда сохранена');
    }

    public function act(TeamInput $r, $id, $op, $target = null)
    {
        return DB::transaction(function () use ($r, $id, $op, $target) {
            $t = rowBy('teams', $id, true);
            abort_if($t->ended, 404);
            $uid = Auth::id();
            if (in_array($op, ['approved', 'rejected', 'transfer', 'exclude']) && ! Auth::user()->admin()) {
                abort_unless($uid === $t->captain_id, 403);
            }
            Gate::authorize($r->user()->admin() ? 'admin' : 'member');
            if ($op === 'exclude') {
                abort_if((int) $target === $t->captain_id, 403);
            }
            match ($op) {
                'apply' => Membership::apply($t, $uid),
                'leave' => Membership::leave($t, $uid, 'Вышел сам'),
                'exclude' => Membership::leave($t, (int) $target, $r->user()->admin() ? 'Исключён администратором' : 'Исключён капитаном'),
                'transfer' => Membership::transfer($t, (int) $target),
                default => Membership::decide($t, (int) $target, $op, $r->validated('comment'))
            };

            return redirect($op === 'leave' ? '/teams' : '/teams/'.$id)->with('ok', 'Изменения сохранены');
        }, 4);
    }
}
