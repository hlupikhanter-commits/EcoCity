<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookingInput;
use App\Services\Booking;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class BookingController
{
    public function captain(Booking $service, $id, $op)
    {
        $t = Auth::user()->team()?->id ?? 0;
        Gate::authorize('captain', $t);
        $service->captain($id, $t, $op);

        return back()->with('ok', 'Регистрация обновлена');
    }

    public function exclude(BookingInput $r, Booking $service, $id, $target)
    {
        Gate::authorize('admin');
        $service->exclude($id, $target, $r->reason);

        return back()->with('ok', 'Команда исключена');
    }

    public function attendance(BookingInput $r, Booking $service, $id)
    {
        Gate::authorize('admin');
        $service->attendance($id, $r->validated('present', []));

        return back()->with('ok', 'Отметки сохранены');
    }
}
