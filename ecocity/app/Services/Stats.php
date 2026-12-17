<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class Stats
{
    public static function numbers()
    {
        return Cache::remember('stats', cfg('stats_cache_minutes') * 60, fn () => [
            'Волонтёров' => dbt('users')->where('role', 'user')->where('is_blocked', false)->count(),
            'Активных команд' => dbt('teams')->whereNull('ended')->count(),
            'Акций завершено' => dbt('events')->where('status', 'done')->count(),
            'Участий в акциях' => dbt('participants as p')->join('registrations as r', 'registration_id', '=', 'r.id')->join('events as e', 'r.event_id', '=', 'e.id')->where('e.status', 'done')->where('r.status', 'confirmed')->where('present', 1)->count()]);
    }

    public static function events()
    {
        $t = auth()->user()?->team()?->id ?? 0;
        $counts = dbt('registrations as r')->join('participants as p', 'p.registration_id', '=', 'r.id')->where('r.status', 'confirmed')->groupBy('r.event_id')->selectRaw('r.event_id,count(*) used');

        return dbt('events as e')->join('directions as d', 'direction_id', '=', 'd.id')->leftJoinSub($counts, 'booked', 'booked.event_id', '=', 'e.id')->leftJoin('registrations as mine', fn ($j) => $j->on('mine.event_id', '=', 'e.id')->where('mine.active_team', '=', $t))->selectRaw('e.*, d.name area,d.photo,coalesce(used,0) occupied,greatest(0,capacity-coalesce(used,0)) free,mine.status mine');
    }

    public static function picture($e, $size = 'small')
    {
        return $e->image ? "/storage/{$e->image}-$size.webp" : "/media/images/event-{$e->photo}.jpg";
    }
}
