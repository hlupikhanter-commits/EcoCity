<x-layout title="Команды"><div class="between"><h1>Команды</h1>@if(!auth()->user()->admin()&&!auth()->user()->team())<a class="btn" href="/teams/new">Создать команду</a>@endif</div>
<form class="filters"><x-f n="q" l="Название команды"/><x-f n="sort" l="Сортировка" :options="['name'=>'По названию','size'=>'По числу участников']"/>
<label><input type="checkbox" name="free" value="1" @checked(request('free'))> Есть места</label>
@can('admin')<label><input type="checkbox" name="ended" value="1" @checked(request('ended'))> Включая расформированные</label>@endcan<button>Найти</button></form>
<div class="grid">@forelse($items as $t)<article><img src="/media/icons/team.svg" alt=""><h3><a href="/teams/{{ $t->id }}">{{ $t->name }} →</a></h3>{{ $t->ended?'Расформирована':'Капитан · '.$t->captain }}<p>{{ $t->size }} из {{ cfg('max_team_size') }} участников<br>Подтверждено мероприятий · {{ $t->total }}</p></article>@empty<p>Команд не найдено.</p>@endforelse</div>{{ $items->links() }}</x-layout>
