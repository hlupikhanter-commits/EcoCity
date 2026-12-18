<?php

namespace App\Http\Controllers;

use App\Services\Membership;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class InviteController
{
    private function invite($token, $lock = false)
    {
        $q = dbt('invites')->where('digest', hash('sha256', $token))->where('revoked', false)->where('expires', '>', now())->whereColumn('uses', '<', 'max_uses');

        return ($lock ? $q->lockForUpdate() : $q)->first() ?? abort(404, __('eco.invite'));
    }

    public function manage($id, $target = null)
    {
        return DB::transaction(function () use ($id, $target) {
            $t = rowBy('teams', $id, true);
            Gate::authorize('captain', (int) $id);
            abort_unless(! $t->ended && $t->captain_id === Auth::id(), 403);
            if ($target !== null) {
                abort_unless(rowBy('invites', $target, true)->team_id === $t->id, 404);
                changeEco('invites', $target, ['revoked' => true]);

                return back()->with('ok', 'Ссылка отозвана');
            }
            $token = bin2hex(random_bytes(32));
            addEco('invites', ['digest' => hash('sha256', $token), 'team_id' => $id, 'expires' => now()->addHours(cfg('invite_ttl_hours')), 'max_uses' => cfg('invite_max_uses')]);

            return redirect('/teams/'.$id)->with('link', encrypt(url('/invite/'.$token)));
        });
    }

    public function show($token)
    {
        $i = $this->invite($token);
        $t = rowBy('teams', $i->team_id);
        if (Auth::guest()) {
            session(['url.intended' => request()->url()]);
        }

        return view('invite', compact('t'));
    }

    public function accept($token)
    {
        Gate::authorize('member');
        $t = DB::transaction(function () use ($token) {
            $candidate = $this->invite($token);
            $t = rowBy('teams', $candidate->team_id, true);
            $i = $this->invite($token, true);
            Membership::join($t, Auth::id());
            changeEco('invites', $i->id, ['uses' => $i->uses + 1], 'accept');

            return $t;
        }, 4);

        return redirect('/teams/'.$t->id)->with('ok', 'Вы вступили в команду');
    }
}
