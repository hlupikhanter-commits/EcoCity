<?php

namespace App\Services;

use App\Enums\Phase;

class Report
{
    private function participants()
    {
        return dbt('events as e')->join('registrations as r', 'r.event_id', '=', 'e.id')->join('participants as p', 'p.registration_id', '=', 'r.id')->where('r.status', 'confirmed');
    }

    public function summary()
    {
        $totals = periodEco($this->participants(), 'e.starts')->groupBy('e.direction_id')->selectRaw("e.direction_id,count(distinct r.team_id) teams,count(distinct p.user_id) volunteers,round(100*avg(if(e.status='done',p.present,null)),1) attendance");
        $events = periodEco(Stats::events(), 'e.starts')->selectRaw('e.direction_id');
        $phases = collect(Phase::cases())->map(fn ($p) => "sum(ev.status='{$p->value}') as count_{$p->value}")->implode(',');

        return dbt('directions as d')->leftJoinSub($events, 'ev', 'ev.direction_id', '=', 'd.id')->leftJoinSub($totals, 'tot', 'tot.direction_id', '=', 'd.id')->groupBy('d.id', 'd.name', 'tot.teams', 'tot.volunteers', 'tot.attendance')->selectRaw("d.name,$phases,tot.teams,tot.volunteers,tot.attendance,round(100*avg(ev.occupied/ev.capacity),1) occupancy")->get();
    }

    public function leaders()
    {
        return periodEco($this->participants(), 'e.starts')->join('users as u', 'p.user_id', '=', 'u.id')->where('e.status', 'done')->where('p.present', true)->groupBy('u.id', 'u.name')->selectRaw('u.name, count(distinct e.id) visits')->orderByDesc('visits')->orderBy('u.id')->limit(10)->get();
    }

    public function detail($id)
    {
        return $this->participants()->join('teams as t', 'r.team_id', '=', 't.id')->join('users as u', 'p.user_id', '=', 'u.id')->where('e.id',$id)->orderBy('t.name')->orderBy('u.name')->selectRaw("t.name team,u.name,u.email,if(e.status='done',if(p.present,'Присутствовал','Отсутствовал'),'—') attendance");
    }
}
