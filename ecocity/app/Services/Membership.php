<?php

namespace App\Services;

use App\Enums\Decision;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class Membership
{
    public static function current($uid)
    {
        return dbt('memberships')->where('active_user', $uid)->lockForUpdate()->first();
    }

    public static function available($team, $uid)
    {
        $u = rowBy('users', $uid, true);
        ensureEco(! $team->ended && ! $u->is_blocked && $u->role === 'user', 'Вступление недоступно.');
        if ($m = self::current($uid)) {
            ensureEco(false, __('eco.member', ['team' => rowBy('teams', $m->team_id)->name]));
        }
        ensureEco(Booking::people($team->id)->count() < cfg('max_team_size'), __('eco.full', ['team' => $team->name, 'max' => cfg('max_team_size')]));
    }

    public static function join($team, $uid)
    {
        self::available($team, $uid);
        addEco('memberships', ['user_id' => $uid, 'team_id' => $team->id, 'joined' => now()]);
        Booking::sync($team->id, $uid, true);
        self::voidPending('user_id', $uid);
        Cache::forget('stats');
    }

    private static function voidPending($key, $id)
    {
        foreach (dbt('requests')->where($key, $id)->where('status', 'pending')->lockForUpdate()->get() as $r) {
            changeEco('requests', $r->id, ['status' => 'void']);
            tell([$r->user_id], 'Заявка в команду «'.rowBy('teams', $r->team_id)->name.'» аннулирована.');
        }
    }

    public static function leave($team, $uid, $reason)
    {
        $m = self::current($uid);
        abort_unless($m && $m->team_id === $team->id, 404);
        if ($team->captain_id === $uid) {
            ensureEco(Booking::people($team->id)->count() === 1, __('eco.captain'));
            $reason = 'Команда расформирована';
            changeEco('teams', $team->id, ['ended' => now()], 'dissolve');
            self::voidPending('team_id', $team->id);
            dbt('invites')->where('team_id', $team->id)->update(['revoked' => 1]);
            Cache::forget('stats');
        }
        changeEco('memberships', $m->id, ['ended' => now(), 'reason' => $reason], 'leave');
        Booking::sync($team->id, $uid, false);
        if ($reason !== 'Вышел сам') {
            tell([$uid], $team->name.' · '.$reason);
        }
    }

    public static function apply($team, $uid)
    {
        self::available($team, $uid);
        $q = dbt('requests')->where('team_id', $team->id)->where('user_id', $uid);
        ensureEco(! (clone $q)->where('status', 'pending')->exists(), 'Заявка уже на рассмотрении.');
        if ($date = $q->where('status', 'rejected')->max('updated_at')) {
            $until = Carbon::parse($date)->addHours(cfg('reapply_cooldown_hours'));
            ensureEco(now()->gte($until), __('eco.cool', ['team' => $team->name, 'datetime' => localdate($until)]));
        }
        addEco('requests', ['team_id' => $team->id, 'user_id' => $uid, 'status' => 'pending']);
        tell([$team->captain_id], 'Новая заявка на вступление в команду «'.$team->name.'».');
    }

    public static function decide($team, $id, $state, $comment)
    {
        $r = rowBy('requests', $id, true);
        abort_unless($r->team_id === $team->id, 404);
        if ($state === 'withdrawn') {
            Gate::authorize('self', $r->user_id);
        } else {
            Gate::authorize('captain', $team->id);
        }
        ensureEco($r->status === 'pending', 'Заявка уже рассмотрена.');
        changeEco('requests', $id, ['status' => $state, 'comment' => $comment, 'updated_at' => now()]);
        if ($state === 'approved') {
            self::join($team, $r->user_id);
        }
        tell([$r->user_id], $team->name.' · '.Decision::from($state)->label().' '.$comment);
    }

    public static function transfer($team, $uid)
    {
        abort_unless(self::current($uid)?->team_id === $team->id && $uid !== $team->captain_id, 403);
        changeEco('teams', $team->id, ['captain_id' => $uid], 'transfer');
        tell(Booking::people($team->id), 'Новый капитан команды «'.$team->name.'» — '.rowBy('users', $uid)->name);
    }
}
