@php($title=$e?'Редактирование · '.$e->name:'Новое мероприятие')
<x-layout :title="$title"><h1>{{ $title }}</h1>
<form class="panel" method="post" enctype="multipart/form-data" action="/events{{ $e?'/'.$e->id:'' }}">@csrf
@if($e)@method('PUT')<input type="hidden" name="version" value="{{ $e->version }}">@endif
<div class="split"><div><x-f n="name" l="Название" :value="$e?->name" required/><x-f n="direction_id" l="Направление" :options="nameMap('directions')" :value="$e?->direction_id" required/>
<x-f n="description" type="textarea" l="Описание" hint="От 50 до 10 000 символов" :value="$e?->description" required/>
<x-f n="address" l="Адрес" :value="$e?->address" required/><x-f n="capacity" type="number" l="Лимит участников" :value="$e?->capacity" required/></div>
<div><p>Местное время Астаны</p>@foreach(['starts'=>'Начало','ends'=>'Окончание','opens'=>'Открытие регистрации','closes'=>'Закрытие регистрации'] as $key=>$label)
<x-f :n="$key" :l="$label" type="datetime-local" :value="$e?localdate($e->$key,'Y-m-d\TH:i'):''" required/>@endforeach
<x-f n="image" type="file" l="Изображение" hint="JPEG, PNG или WebP · до 2 МБ · от 800 × 450"/>
@if($e?->image)<label><input type="checkbox" name="remove" value="1"> Удалить изображение</label>@endif</div></div><button>Сохранить</button></form></x-layout>
