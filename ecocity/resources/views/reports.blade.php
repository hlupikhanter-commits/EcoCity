<x-layout title="Отчёты"><h1>Отчёты</h1><form class="filters"><x-f n="from" l="С" type="date"/><x-f n="to" l="По" type="date"/><x-f n="event" l="Мероприятие для детализации" :options="nameMap('events')"/><button>Сформировать</button></form>
<h2>По направлениям</h2><div class="scroll"><table><tr><th>Направление</th>@foreach(App\Enums\Phase::labels() as $label)<th>{{ $label }}</th>@endforeach<th>Команды</th><th>Участники</th><th>Заполняемость</th><th>Посещаемость</th></tr>
@foreach($summary as $s)<tr><td>{{ $s->name }}</td>@foreach(App\Enums\Phase::cases() as $p)<td>{{ $s->{'count_'.$p->value}??0 }}</td>@endforeach<td>{{ $s->teams??0 }}</td><td>{{ $s->volunteers??0 }}</td><td>{{ $s->occupancy??0 }}%</td><td>{{ isset($s->attendance)?$s->attendance.'%':'—' }}</td></tr>@endforeach</table></div>
<h2>Топ-10 волонтёров</h2><ol>@forelse($leaders as $u)<li>{{ $u->name }} · {{ $u->visits }}</li>@empty<li>Нет посещений за этот период.</li>@endforelse</ol>
@if($event)<div class="between"><h2>{{ $event->name }}</h2><a href="/reports/events/{{ $event->id }}.csv">Скачать CSV ↓</a></div>
<p>{{ localdate($event->starts) }} · {{ $event->address }}</p>
<div class="grid">@foreach($totals as $label=>$value)<div class="panel">{{ $label }} · <strong>{{ $value }}</strong></div>@endforeach</div>
<div class="scroll"><table><tr><th>Команда</th><th>Участник</th><th>Почта</th><th>Присутствие</th></tr>@foreach($rows as $r)<tr>@foreach($r as $v)<td>{{ $v }}</td>@endforeach</tr>@endforeach</table></div>@endif</x-layout>
