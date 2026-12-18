<?php

namespace App\Http\Controllers;

use App\Http\Requests\BlockInput;
use App\Http\Requests\Input;
use App\Services\Membership;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UserController
{
    public function index(Input $r)
    {
        $q = dbt('users as u')->leftJoin('memberships as m', 'active_user', '=', 'u.id')->leftJoin('teams as t', 'm.team_id', '=', 't.id')->select(['u.id', 'u.email', 'u.name', 'u.phone', 'u.role', 'u.created_at', 'u.is_blocked', 'u.reason', 't.name as team', 't.captain_id']);
        if ($r->filled('blocked')) {
            $q->where('u.is_blocked', $r->blocked);
        }
        if ($r->team_filter) {
            $q->whereNull('t.id', 'and', $r->team_filter === 'with');
        }
        if ($r->q) {
            $q->where(function ($x) use ($r) {
                $x->where('u.name', 'like', "%{$r->q}%")->orWhere('email', 'like', "%{$r->q}%");
                if ($phone = phoneclean($r->q)) {
                    $x->orWhere('phone', 'like', "%$phone%");
                }
            });
        }
        $q->orderBy(str_starts_with($r->sort ?? '', 'date') ? 'u.created_at' : 'u.name', str_ends_with($r->sort ?? '', 'desc') ? 'desc' : 'asc')->orderBy('u.id');
        $headers = ['Имя', 'Телефон', 'Почта', 'Команда', 'Статус', 'Регистрация'];
        $row = fn ($u) => [$u->name, telephone($u->phone), $u->email, ($u->team ?? '—').($u->captain_id === $u->id ? ' · Капитан' : ''), $u->is_blocked ? 'Заблокирован' : 'Активен', localdate($u->created_at)];
        if ($r->is('users/export.csv')) {
            auditEco('export', 'users', null);

            return csvEco('users', $headers, $q->lazy(500)->map($row));
        }
        $items = $q->paginate(15)->withQueryString();

        return view('users', compact('items', 'row', 'headers'));
    }

    public function block(BlockInput $r, $id)
    {
        Gate::authorize('admin');
        DB::transaction(function () use ($r, $id) {
            $u = rowBy('users', $id, true);
            abort_if($u->role === 'admin', 403);
            if ($r->boolean('block') && ($m = Membership::current($u->id))) {
                Membership::leave(rowBy('teams', $m->team_id, true), $u->id, 'Заблокирован');
            }
            changeEco('users', $id, ['is_blocked' => $r->boolean('block'), 'reason' => $r->validated('reason'), 'remember_token' => null], 'block');
            Cache::forget('stats');
        }, 4);

        return back()->with('ok', 'Статус обновлён');
    }
}
