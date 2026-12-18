<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Booking
{
    public static function people($t)
    {
        return dbt('memberships')->where('team_id', $t)->whereNull('ended')->pluck('user_id');
    }

    public static function roster($id)
    {
        return dbt('participants')->where('registration_id', $id)->pluck('user_id');
    }

    public static function used($id)
    {
        return dbt('participants as p')->join('registrations as r', 'r.id', '=', 'p.registration_id')->where('r.event_id', $id)->where('r.status', 'confirmed')->count();
    }

    public static function conflict($t, $e)
    {
        return dbt('registrations as r')->join('events as e', 'e.id', '=', 'r.event_id')->where('r.active_team', $t)->where('e.id', '!=', $e->id)->whereIn('e.status', ['open', 'closed'])->where('e.starts', '<', $e->ends)->where('e.ends', '>', $e->starts)->value('e.name');
    }

    public static function window($e): bool
    {
        return $e->status === 'open' && now()->gte($e->opens) && now()->lt($e->closes);
    }

    public static function promote($e)
    {
        if (! self::window($e)) {
            return;
        }
        $free = $e->capacity - self::used($e->id);
        $waiting = dbt('registrations')->where('event_id', $e->id)->where('status', 'waiting')->orderBy('created_at')->orderBy('id')->lockForUpdate()->get();
        foreach ($waiting as $r) {
            if ($free < cfg('min_team_size')) {
                break;
            }
            $people = self::roster($r->id);
            if ($people->count() > $free || $people->count() < cfg('min_team_size') || self::conflict($r->team_id, $e)) {
                continue;
            }
            changeEco('registrations', $r->id, ['status' => 'confirmed'], 'promote');
            $free -= $people->count();
            tell($people, 'Ваша команда прошла из листа ожидания на мероприятие «'.$e->name.'».');
        }
    }

    public static function sync($t, $uid, $joining)
    {
        $regs = dbt('registrations')->where('active_team', $t)->orderBy('event_id')->lockForUpdate()->get();
        foreach ($regs as $r) {
            $e = rowBy('events', $r->event_id, true);
            if (in_array($e->status, ['done', 'cancelled'])) {
                continue;
            }
            ensureEco($e->status === 'open' && now()->lt($e->closes), __('eco.frozen', ['event' => $e->name]));
            $size = self::people($t)->count();
            if (! $size) {
                changeEco('registrations', $r->id, ['status' => 'withdrawn']);
                self::promote($e);

                continue;
            }
            if ($r->status === 'confirmed') {
                if ($joining) {
                    $free = $e->capacity - self::used($e->id);
                    ensureEco($free >= 1, __('eco.overflow', ['event' => $e->name, 'available' => $free, 'required' => 1]));
                } else {
                    ensureEco($size >= cfg('min_team_size'), __('eco.min', ['min' => cfg('min_team_size')]));
                }
            }
            if ($joining) {
                dbt('participants')->insert(['registration_id' => $r->id, 'user_id' => $uid]);
            } else {
                dbt('participants')->where('registration_id', $r->id)->where('user_id', $uid)->delete();
                self::promote($e);
            }
        }
    }

    public function captain($id, $team, $op)
    {
        DB::transaction(function () use ($id, $team, $op) {
            $t = rowBy('teams', $team, true);
            abort_unless(! $t->ended && $t->captain_id === Auth::id(), 403);
            $e = rowBy('events', $id, true);
            abort_if($e->status === 'draft', 404);
            ensureEco($e->status === 'open' && now()->lt($e->closes), __('eco.closed', ['event' => $e->name]));
            ensureEco(now()->gte($e->opens), __('eco.early', ['event' => $e->name, 'datetime' => localdate($e->opens)]));
            $current = dbt('registrations')->where('event_id', $id)->where('active_team', $team)->lockForUpdate()->first();
            if ($op === 'withdraw') {
                ensureEco($current, 'Нет действующей регистрации.');
                changeEco('registrations', $current->id, ['status' => 'withdrawn'], 'withdraw');
                self::promote($e);

                return;
            }
            ensureEco(! $current, __('eco.duplicate', ['team' => $t->name]));
            $ids = self::people($team);
            $size = $ids->count();
            ensureEco($size >= cfg('min_team_size'), __('eco.min', ['min' => cfg('min_team_size')]));
            if ($conflict = self::conflict($team, $e)) {
                ensureEco(false, __('eco.overlap', ['team' => $t->name, 'event' => $conflict]));
            }
            $free = max(0, $e->capacity - self::used($id));
            ensureEco($free >= $size || $op === 'wait', __('eco.space', ['required' => $size, 'available' => $free]));
            $state = $free >= $size ? 'confirmed' : 'waiting';
            $rid = addEco('registrations', ['team_id' => $team, 'event_id' => $id, 'status' => $state]);
            dbt('participants')->insert($ids->map(fn ($uid) => ['registration_id' => $rid, 'user_id' => $uid])->all());
            if ($state === 'confirmed') {
                tell($ids, 'Регистрация подтверждена · '.$e->name);
            }
        }, 5);
    }

    public function exclude($id, $rid, $reason)
    {
        DB::transaction(function () use ($id, $rid, $reason) {
            $e = rowBy('events', $id, true);
            $r = rowBy('registrations', $rid, true);
            abort_if($r->event_id !== $e->id, 404);
            ensureEco(in_array($e->status, ['open', 'closed']) && $r->active_team, 'Эта регистрация недоступна для изменения.');
            changeEco('registrations', $rid, ['status' => 'excluded', 'reason' => $reason], 'exclude');
            tell(self::roster($rid), 'Команда исключена из мероприятия «'.$e->name.'». '.$reason);
            self::promote($e);
        }, 4);
    }

    public function attendance($id, $present)
    {
        DB::transaction(function () use ($id, $present) {
            $e = rowBy('events', $id, true);
            ensureEco($e->status === 'done' && now()->lte(Carbon::parse($e->ends)->addDays(7)), 'Срок редактирования отметок истёк.');
            $ids = dbt('participants as p')->join('registrations as r', 'r.id', '=', 'registration_id')->where('r.event_id', $id)->where('r.status', 'confirmed')->pluck('p.id');
            abort_if(array_diff($present, $ids->all()), 403);
            $q = dbt('participants')->whereIn('id', $ids);
            $old = (clone $q)->where('present', true)->pluck('id')->all();
            $q->update(['present' => false]);
            dbt('participants')->whereIn('id', $present)->update(['present' => true]);
            auditEco('attendance', 'events', $id, $old, $present);
            Cache::forget('stats');
            DB::afterCommit(fn () => Cache::forget('stats'));
        });
    }
}
