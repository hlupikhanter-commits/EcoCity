<x-layout title="Экологические мероприятия"><div class="between"><h1>Экологические мероприятия</h1>@can('admin')<a class="btn" href="/events/new">Создать мероприятие</a>@endcan</div>
<p>Выберите район и удобное время для своей команды. Время указано по Астане.</p>
<form class="filters"><x-f n="q" l="Название или адрес"/><x-f n="direction" l="Направление" :options="nameMap('directions')"/>
<x-f n="status" l="Статус" :options="array_diff_key(App\Enums\Phase::labels(),auth()->user()?->admin()?[]:['draft'=>1])"/>
<x-f n="from" type="date" l="С"/><x-f n="to" type="date" l="По"/><x-f n="sort" l="Сортировка" :options="['date'=>'По дате','free'=>'Больше мест']"/>
<label><input type="checkbox" name="free" value="1" @checked(request('free'))> Только со свободными местами</label><button>Применить</button><a href="/events">Сбросить</a></form>
@include('cards'){{ $events->links() }}</x-layout>
