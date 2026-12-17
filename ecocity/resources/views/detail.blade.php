@php
$img=App\Services\Stats::picture($e,'large');
$desc=Str::limit(strip_tags($e->description),159,'…',true);
@endphp
<x-layout :title="$e->name" :description="$desc" :image="$img">
<div class="split"><section><a href="/events">← Все мероприятия</a><h1>{{ $e->name }}</h1><span class="tag">{{ App\Enums\Phase::from($e->status)->label() }}</span>
<p>{{ $e->area }} · {{ $e->address }}</p><strong>{{ localdate($e->starts) }} — {{ localdate($e->ends) }}</strong> · {{ (strtotime($e->ends)-strtotime($e->starts))/60 }} мин
<p class="pre">{{ $e->description }}</p></section><img class="cover" src="{{ $img }}" alt=""></div>
<section class="panel"><h2>Регистрация</h2>{{ localdate($e->opens) }} — {{ localdate($e->closes) }}<p>Занято {{ $e->occupied }}, свободно {{ $e->free }} из {{ $e->capacity }}</p>
@if($e->reason)<p>{{ $e->reason }}</p>@endif
@if($e->status==='open'&&now()->lt($e->opens))<p>Регистрация начнётся {{ localdate($e->opens) }}</p>@endif
@guest<a class="btn" href="/login">Войти для регистрации команды</a>@endguest
</section></x-layout>
