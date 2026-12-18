@php
$base='/teams/'.$t->id;
$lead=$user->leads($t->id);
$my=$pending->firstWhere('user_id',$user->id);
@endphp
<x-layout :title="$t->name"><a href="/teams">← Команды</a><h1>{{ $t->name }}</h1><p class="pre">{{ $t->description }}</p>@unless($t->ended)<strong>Капитан · {{ $cap->name }}</strong>@endunless
@if($t->ended)<p>Расформирована {{ localdate($t->ended) }}</p>
@elseif(!$user->admin()&&!$user->team())<div class="row">@if($my)Заявка на рассмотрении <x-post url="{{ $base }}/withdrawn/{{ $my->id }}" label="Отозвать заявку"/>@else<x-post url="{{ $base }}/apply" label="Подать заявку"/>@endif</div>@endif
<div class="split"><section><h2>Участники</h2>
@foreach($history->whereNull('ended') as $m)<article>{{ $m->name }} · с {{ localdate($m->joined) }}
@if(($lead||$user->admin())&&$m->user_id!==$cap->id)<details><summary>Управление</summary>
<x-post url="{{ $base }}/exclude/{{ $m->user_id }}" label="Исключить" soft/>
@if($lead)<x-post url="{{ $base }}/transfer/{{ $m->user_id }}" label="Передать капитанство"><x-f n="current_password" type="password" l="Ваш пароль" required/></x-post>@endif</details>@endif</article>@endforeach
@if($user->team()?->id===$t->id)<x-post url="{{ $base }}/leave" label="Покинуть команду" soft/>@endif</section>
<section><h2>Мероприятия</h2>@forelse($regs as $reg)<article><a href="/events/{{ $reg->event_id }}">{{ $reg->name }}</a><br>{{ App\Enums\Entry::from($reg->status)->label() }}</article>@empty<p>Пока нет регистраций</p>@endforelse
@if($lead)<a href="{{ $base }}/edit">Редактировать команду →</a><h2>Заявки</h2>
@forelse($pending as $r)<article>{{ $r->name }}<x-post url="{{ $base }}/approved/{{ $r->id }}" label="Одобрить"/><details><summary>Отклонить</summary><x-post url="{{ $base }}/rejected/{{ $r->id }}" label="Отклонить" soft><x-f n="comment" l="Комментарий"/></x-post></details></article>@empty<p>Нет заявок</p>@endforelse
<h2>Приглашения</h2><x-post url="{{ $base }}/invitations" label="Создать ссылку"/>
@if(session('link'))<p class="success">Скопируйте ссылку сейчас. Она отображается один раз.<br>{{ decrypt(session('link')) }}</p>@endif
@foreach(dbt('invites')->where('team_id',$t->id)->latest()->get() as $i)
@php($active=!$i->revoked&&now()->lt($i->expires)&&$i->uses<$i->max_uses)
<article>{{ localdate($i->created_at) }} — {{ localdate($i->expires) }}<p>{{ $i->uses }}/{{ $i->max_uses }} · {{ $active?'Активно':($i->revoked?'Отозвано':($i->uses>=$i->max_uses?'Исчерпано':'Истекло')) }}</p>@if($active)<x-post url="{{ $base }}/invitations/{{ $i->id }}" label="Отозвать" soft/>@endif</article>
@endforeach
@endif</section></div>
@can('admin')<h2>История членства</h2>@foreach($history as $m)<p>{{ $m->name }} · {{ localdate($m->joined) }} — {{ localdate($m->ended) }} {{ $m->reason }}</p>@endforeach @endcan</x-layout>
