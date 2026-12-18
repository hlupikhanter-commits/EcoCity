<?php

namespace App\Http\Controllers;

use App\Http\Requests\Input;
use App\Services\Report;

class ReportController
{
    public function index(Input $r, Report $reports)
    {
        $event = $r->filled('event') ? rowBy('events', $r->event) : null;
        $rows = $event ? $reports->detail($event->id)->get() : collect();

        return view('reports', ['summary' => $reports->summary(), 'leaders' => $reports->leaders(), 'event' => $event, 'totals' => $event ? $reports->totals($event) : [], 'rows' => $rows]);
    }

    public function export(Report $reports, $id)
    {
        $event = rowBy('events', $id);
        auditEco('export', 'events', $id);

        return csvEco('event-'.$id, ['Команда', 'Участник', 'Почта', 'Присутствие'], $reports->exportRows($event));
    }
}
