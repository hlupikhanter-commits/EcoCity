<?php

namespace App\Services;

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
                dbt('participants')->where('registration_id',$r->id)->where('user_id',$uid)->delete();
                self::promote($e);
            }
        }
    }
}
