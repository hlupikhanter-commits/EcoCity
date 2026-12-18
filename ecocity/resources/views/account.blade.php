@php
$u=auth()->user();
$title=['login'=>'Вход','register'=>'Регистрация','profile'=>'Профиль','profile/password'=>'Смена пароля'][request()->path()];
@endphp
<x-layout :title="$title"><div class="split"><section class="panel"><h1>{{ $title }}</h1>
@if($u?->temporary)<p>Замените временный пароль, чтобы продолжить.</p>@endif
<form method="post">@csrf
@if(request()->is('profile','register'))
<x-f n="name" l="Имя" :value="$u?->name" required/>
<x-f n="phone" l="Телефон" hint="+7 (701) 123-45-67" :value="$u?telephone($u->phone):''" type="tel" required/>
@endif
@if(!request()->is('profile/password'))<x-f n="email" l="Электронная почта" type="email" :value="$u?->email" required/>@endif
@if(request()->is('profile/password'))<x-f n="current_password" l="Текущий пароль" type="password" required/>@endif
@if(!request()->is('profile'))<x-f n="password" l="Пароль" type="password" required/>
@if(request()->is('login'))<label><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Запомнить меня</label>
@else<x-f n="password_confirmation" l="Повторите пароль" hint="Минимум 8 символов, буква и цифра" type="password" required/>@endif
@endif
<button>{{ $u?'Сохранить':(request()->is('login')?'Войти':'Зарегистрироваться') }}</button></form>
@if(request()->is('profile'))<p><a href="/profile/password">Сменить пароль</a></p>@endif
</section>
@if(isset($my))<section><h2>{{ $u->name }}</h2><p>В EcoCity с {{ localdate($u->created_at) }}</p>
<p>{{ $u->team()?->name??'Без команды' }} {{ $u->team()?->captain_id===$u->id?'· Капитан':'' }}</p>
@if($pref)<p>{{ $pref->area }} · {{ collect(json_decode($pref->times))->map(fn($time)=>['morning'=>'Будни утром','evening'=>'Будни вечером','weekend'=>'Выходные'][$time]??$time)->implode(', ') }} · {{ $pref->team??'Индивидуально' }}</p>@endif
<h2>Мои мероприятия</h2>
<h3>Предстоящие</h3>
@forelse($my->where('status','!=','done') as $e)
<p><a href="/events/{{ $e->id }}">{{ $e->name }}</a><br>{{ localdate($e->starts) }} · {{ $e->address }}</p>
@empty<p>Пока нет предстоящих мероприятий.</p>@endforelse
<h3>История участия</h3>
@forelse($my->where('status','done')->reverse() as $e)
<p><a href="/events/{{ $e->id }}">{{ $e->name }}</a><br>{{ localdate($e->starts) }} · {{ $e->present?'Присутствовал':'Отсутствовал' }}</p>
@empty<p>История пока пуста.</p>@endforelse</section>
@else<img class="cover" src="/media/images/volunteer.jpg" alt="">@endif
</div></x-layout>
