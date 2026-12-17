<div class="grid">@forelse($events as $e)
<article class="card"><div class="art"><img src="{{ App\Services\Stats::picture($e) }}" alt=""><span class="tag">{{ App\Enums\Phase::from($e->status)->label() }}</span></div>
<div class="copy"><small>{{ $e->area }}</small><h3><a href="/events/{{ $e->id }}">{{ $e->name }}</a></h3>
<div class="meta"><img src="/media/icons/calendar.svg" alt="">{{ localdate($e->starts) }} – {{ localdate($e->ends,'H:i') }}</div><div class="meta"><img src="/media/icons/location.svg" alt="">{{ $e->address }}</div>
<p>{{ Str::limit($e->description,190) }}</p>
@if($e->mine)<b>{{ App\Enums\Entry::from($e->mine)->label() }}</b>@endif
<div class="between"><small>занято {{ $e->occupied }}, свободно {{ $e->free }}</small><a href="/events/{{ $e->id }}">Подробнее →</a></div></div></article>
@empty<p>Подходящих мероприятий пока нет.</p>@endforelse</div>
