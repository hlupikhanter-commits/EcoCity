<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Lifecycle
{
    public function save($id, $data, $version, $file, $remove)
    {
        return DB::transaction(function () use ($id, $data, $version, $file, $remove) {
            $old = $id ? rowBy('events', $id, true) : null;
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
            if (! $id) {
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
}
