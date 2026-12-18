<?php

namespace App\Services;

use App\Mail\Letter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class Review
{
    public function process($id, $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $a = rowBy('applications', $id, true);
            ensureEco($a->status === 'pending', __('eco.review', ['id' => $id]));
            $approved = $data['decision'] === 'approved';
            $uid = null;
            $msg = 'Заявка рассмотрена';
            if ($approved) {
                ensureEco(! dbt('users')->where('email', $a->email)->exists(), __('eco.email'));
                ensureEco(! dbt('users')->where('phone', $a->phone)->exists(), 'Телефон уже используется.');
                $password = Str::password(12);
                $uid = addEco('users', ['name' => $a->name, 'email' => $a->email, 'phone' => $a->phone, 'temporary' => true, 'password' => Hash::make($password)]);
                if ($a->team) {
                    $t = dbt('teams')->where('active_name', Str::squish($a->team))->lockForUpdate()->first();
                    if ($t && Booking::people($t->id)->count() >= cfg('max_team_size')) {
                        $msg .= '. '.__('eco.full', ['team' => $t->name, 'max' => cfg('max_team_size')]);
                    } elseif ($t) {
                        addEco('requests', ['team_id' => $t->id, 'user_id' => $uid, 'status' => 'pending']);
                        tell([$t->captain_id], 'Новая заявка в команду '.$t->name);
                    } else {
                        $msg .= '. Активная команда с таким названием не найдена.';
                    }
                }
                $body = "Временный пароль для входа в EcoCity — {$password}. При входе смените пароль.";
                Cache::forget('stats');
            } else {
                $body = $data['reason'];
            }
            changeEco('applications', $id, ['status' => $data['decision'], 'user_id' => $uid, 'reason' => $data['reason'] ?? null], 'review');
            Mail::to($a->email)->send(new Letter($approved ? 'Заявка одобрена' : 'Заявка отклонена', $body));

            return $msg;
        });
    }
}
