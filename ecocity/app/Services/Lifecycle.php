<?php

namespace App\Services;

use App\Enums\Phase;
use App\Mail\Cancellation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class Lifecycle
{
    public function save($id, $data, $version, $file, $remove)
    {
        return DB::transaction(function () use ($id, $data, $version, $file, $remove) {
            $old = $id !== null ? rowBy('events', $id, true) : null;
            if ($old) {
                ensureEco($old->version === $version, __('eco.version'));
                ensureEco($data['capacity'] >= Booking::used($id), 'Лимит меньше числа занятых мест.', 'capacity');
                if (! in_array($old->status, ['draft', 'open'])) {
                    foreach (['starts', 'ends', 'capacity'] as $key) {
                        ensureEco($data[$key] == $old->$key, 'При текущем статусе поле нельзя менять.', $key);
                    }
                }
                $data['version'] = $version + 1;
                if ($old->starts !== $data['starts'] || $old->ends !== $data['ends'] || $old->address !== $data['address']) {
                    foreach (dbt('registrations')->where('event_id', $id)->whereNotNull('active_team')->get() as $r) {
                        ensureEco(! Booking::conflict($r->team_id, (object) (['id' => $id] + $data)), 'Возникнет пересечение по времени у зарегистрированной команды.');
                        if ($r->status === 'confirmed') {
                            tell(Booking::roster($r->id), 'Изменилось время или место мероприятия «'.$data['name'].'». '.localdate($data['starts']).' · '.$data['address']);
                        }
                    }
                }
            }
            if ($file || $remove) {
                $data['image'] = $file ? Pictures::create($file) : null;
                DB::afterCommit(fn () => Pictures::remove($old?->image));
            }
            if ($id === null) {
                return addEco('events', $data);
            }
            changeEco('events', $id, $data);
            if ($data['capacity'] > $old->capacity) {
                Booking::promote(rowBy('events', $id));
            }

            return $id;
        });
    }

    public function delete($id)
    {
        DB::transaction(function () use ($id) {
            $e = rowBy('events', $id, true);
            ensureEco($e->status === 'draft', 'Удалить можно только черновик.');
            auditEco('delete', 'events', $id, $e);
            dbt('events')->where('id', $id)->delete();
            DB::afterCommit(fn () => Pictures::remove($e->image));
        });
    }

    public static function options($e)
    {
        $next = Phase::from($e->status)->next();

        return array_values(array_filter($next, fn ($s) => match ($s) {
            'draft' => ! dbt('registrations')->where('event_id', $e->id)->exists(),
            'open' => now()->lt($e->closes) && now()->lt($e->starts) && (! $e->closed_deadline || $e->closes > $e->closed_deadline),
            'done' => now()->gte($e->ends),
            default => true
        }));
    }

    public function transition($id, $to, $comment = null, $auto = false)
    {
        return DB::transaction(function () use ($id, $to, $comment, $auto) {
            $e = rowBy('events', $id, true);
            if ($auto && ($e->status !== 'open' || now()->lt($e->closes))) {
                return 0;
            }
            ensureEco(in_array($to, self::options($e)), __('eco.transition', ['from' => Phase::from($e->status)->label(), 'to' => Phase::from($to)->label()]));
            $values = ['version' => $e->version + 1, 'status' => $to];
            if ($to === 'closed') {
                $values['closed_deadline'] = $e->closes;
            }
            if ($to === 'cancelled') {
                $values['reason'] = $comment;
                ensureEco(mb_strlen($comment ?? '') >= 10, 'Укажите причину отмены.');
            }
            changeEco('events', $id, $values, 'status');
            dbt('transitions')->insert(['event_id' => $id, 'previous' => $e->status, 'current_status' => $to, 'actor_id' => $auto ? null : Auth::id(), 'comment' => $comment]);
            foreach (dbt('registrations')->where('event_id', $id)->whereNotNull('active_team')->lockForUpdate()->get() as $r) {
                $people = Booking::roster($r->id);
                if ($to === 'closed' && $r->status === 'waiting') {
                    changeEco('registrations', $r->id, ['status' => 'expired']);
                    tell([rowBy('teams', $r->team_id)->captain_id], 'Лист ожидания истёк · '.$e->name);
                } elseif ($to === 'cancelled') {
                    changeEco('registrations', $r->id, ['status' => 'cancelled']);
                    $text = 'Мероприятие «'.$e->name.'» отменено. '.$comment;
                    tell($people, $text);
                    foreach (dbt('users')->whereIn('id', $people)->pluck('email') as $email) {
                        Mail::to($email)->queue((new Cancellation('Отмена мероприятия', $text))->afterCommit());
                    }
                } else {
                    tell($people, $e->name.' · '.Phase::from($to)->label());
                }
            }
            Cache::forget('stats');
            DB::afterCommit(fn () => Cache::forget('stats'));

            return 1;
        }, 4);
    }
}
