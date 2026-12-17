<x-layout title="Экологические акции в Астане">
<section class="hero"><div class="eyebrow">Астана · Волонтёрское движение</div><h1>Чистый город<br>начинается с тебя</h1>
<p>Вместе убираем парки, очищаем берега Есиля<br> и сажаем деревья в Астане.</p>
@guest<a class="btn" href="/volunteer">Стать волонтёром &nbsp; ↗</a>
@else
@if(!auth()->user()->team()&&!auth()->user()->admin())<a class="btn" href="/teams">Найти команду →</a>
@else<a class="btn" href="/events{{ $next?'/'.$next:'' }}">{{ $next?'Ближайшее мероприятие':'Выбрать мероприятие' }} →</a>@endif
@endguest</section>
<div class="between heading"><h2>Ближайшие мероприятия</h2><a href="/events">Все мероприятия →</a></div>
@include('cards')
<section class="split mission"><img class="cover" src="/media/images/about-team.jpg" alt="Команда EcoCity">
<div><span class="eyebrow">Наша миссия</span><h2>Заботиться о городе каждый день</h2><p>Мы хотим, чтобы из каждого района можно было пешком дойти до чистого сквера. Поэтому собираем соседей на уборки и учим сортировать отходы.</p><a href="/about">О компании →</a></div></section>
<h2>Почему стоит участвовать</h2><div class="grid">
@foreach(['team'=>['Новые знакомства','Знакомьтесь с соседями и собирайте свою команду.'],'clock'=>['Удобное время','Выбирайте акции в будни или выходные рядом с домом.'],'hand-heart'=>['Всё под рукой','Выдадим перчатки, мешки и инструменты. Перед началом проведём инструктаж.']] as $icon=>[$name,$info])
<article><img src="/media/icons/{{ $icon }}.svg" alt=""><h3>{{ $name }}</h3>{{ $info }}</article>@endforeach</div>
<x-stats/>
@guest<section class="panel between"><h2>Начнём с вашего района?</h2><a class="btn" href="/volunteer">Стать волонтёром →</a></section>@endguest
</x-layout>
