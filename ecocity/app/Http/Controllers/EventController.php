<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventInput;
use App\Http\Requests\StatusInput;
use App\Services\Lifecycle;
use Illuminate\Support\Facades\Gate;

class EventController
{
    public function form($id = null)
    {
        return view('event-form', ['e' => $id !== null ? rowBy('events', $id) : null]);
    }

    public function save(EventInput $r, Lifecycle $service, $id = null)
    {
        Gate::authorize('admin');
        $id = $service->save($id, $r->eventData(), $r->integer('version'), $r->file('image'), $r->boolean('remove'));

        return redirect('/events/'.$id)->with('ok', 'Мероприятие сохранено');
    }

    public function remove(Lifecycle $service, $id)
    {
        Gate::authorize('admin');
        $service->delete($id);

        return redirect('/events')->with('ok', 'Черновик удалён');
    }

    public function status(StatusInput $r, Lifecycle $service, $id)
    {
        Gate::authorize('admin');
        $service->transition($id, $r->status, $r->status === 'cancelled' ? $r->reason : $r->comment);

        return back()->with('ok', 'Статус изменён');
    }
}
