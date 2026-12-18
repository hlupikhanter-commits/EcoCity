@props(['title','description'=>null,'image'=>'/media/images/hero.jpg'])
@php
$me=auth()->user();
$nav=['/'=>'Главная','/about'=>'О компании','/events'=>'Мероприятия'];
if(!$me)$nav+=['/volunteer'=>'Как стать волонтёром','/login'=>'Вход','/register'=>'Регистрация'];
else{
$nav['/teams']='Команды';
if($me->team())$nav['/teams/'.$me->team()->id]='Моя команда';
if($me->admin())$nav+=['/users'=>'Пользователи','/applications'=>'Заявки волонтёров · '.dbt('applications')->where('status','pending')->count(),'/reports'=>'Отчёты','/audit'=>'Журнал'];
$nav['/notifications']='Уведомления · '.dbt('notices')->where('user_id',$me->id)->whereNull('read_at')->count();
$nav['/profile']='Профиль';}
$canonical=request('page')==1?request()->fullUrlWithoutQuery('page'):request()->fullUrl();
if(request()->integer('page')>1)$title.=' · Страница '.request()->integer('page');
$description??=$title.' — сообщество волонтёров Астаны EcoCity';
@endphp
<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} · EcoCity</title><meta name="description" content="{{ $description }}">
<meta property="og:title" content="{{ $title }}"><meta property="og:description" content="{{ $description }}"><meta property="og:image" content="{{ url($image) }}">
@unless(request()->is('invite/*'))
<meta property="og:url" content="{{ $canonical }}">
<link rel="canonical" href="{{ $canonical }}">
@else
<meta name="robots" content="noindex, nofollow">
@endunless
<link rel="icon" href="/media/logo/ecocity-emblem.svg"><link rel="stylesheet" href="/site.css"></head><body>
<a href="#main" class="skip">Перейти к содержимому</a>
<header><div class="wrap bar"><a href="/" class="brand"><img src="/media/logo/ecocity-emblem.svg" alt="">EcoCity</a>
<details class="menu"><summary>☰ Меню</summary></details>
<nav>@foreach($nav as $url=>$text)
<a href="{{ $url }}" @if(request()->is(trim($url,'/')?:'/') || ($url!=='/' && request()->is(trim($url,'/').'/*') && !($url==='/teams'&&$me?->team()&&request()->is('teams/'.$me->team()->id,'teams/'.$me->team()->id.'/*')))) aria-current="page" @endif class="{{ $url==='/register'?'btn':'' }}">{{ $text }}</a>
@endforeach
@auth<form method="post" action="/logout">@csrf<button class="soft">Выход</button></form>@endauth
</nav></div></header>
<main id="main" class="wrap">
@if(session('ok'))<p class="success" role="status">{{ session('ok') }}</p>@endif
@if(isset($errors)&&$errors->any())<div role="alert" class="bad">{{ $errors->first() }}</div>@endif
{{ $slot }}
</main><footer><div class="wrap grid"><div><strong>© {{ now()->year }} EcoCity</strong><p>Астана, ул. Кенесары, 40, офис 12<br>+7 (7172) 55-12-34 · info@ecocity.kz</p></div><div><a href="/about">О компании</a> · <a href="/events">Мероприятия</a><p><a href="/volunteer">Как стать волонтёром</a></p></div><div><a href="#">Instagram</a> · <a href="#">Telegram</a> · <a href="#">YouTube</a></div></div></footer></body></html>
