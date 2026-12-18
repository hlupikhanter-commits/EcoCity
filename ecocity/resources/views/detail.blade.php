@php
$img=App\Services\Stats::picture($e,'large');
$desc=Str::limit(strip_tags($e->description),159,'…',true);
@endphp
<x-layout :title="$e->name" :description="$desc" :image="$img">
<div class="split"><section><a href="/events">← Все мероприятия</a><h1>{{ $e->name }}</h1><span class="tag">{{ App\Enums\Phase::from($e->status)->label() }}</span>
<p>{{ $e->area }} · {{ $e->address }}</p><strong>{{ localdate($e->starts) }} — {{ localdate($e->ends) }}</strong> · {{ (strtotime($e->ends)-strtotime($e->starts))/60 }} мин
<p class="pre">{{ $e->description }}</p></section><img class="cover" src="{{ $img }}" alt=""></div>
<section class="panel"><h2>Регистрация</h2>{{ localdate($e->opens) }} — {{ localdate($e->closes) }}<p>Занято {{ $e->occupied }}, свободно {{ $e->free }} из {{ $e->capacity }}</p>
@if($e->reason)<p class="pre">{{ $e->reason }}</p>@endif
@if($e->status==='open'&&now()->lt($e->opens))<p>Регистрация начнётся {{ localdate($e->opens) }}</p>@endif
@guest<a class="btn" href="/login">Войти для регистрации команды</a>@endguest
@php
$base='/events/'.$e->id;
$t=auth()->user()?->team();
$wait=$regs->where('status','waiting')->values();
$confirmed=$regs->where('status','confirmed');
$mine=$t?$regs->firstWhere('active_team',$t->id):null;
$canEdit=$e->status==='done'&&now()->lte(Illuminate\Support\Carbon::parse($e->ends)->addDays(7));
@endphp
@if($e->status==='open'&&now()->gte($e->closes))<p>{{ __('eco.closed',['event'=>$e->name]) }}</p>@endif
<p>В листе ожидания · {{ $wait->count() }}</p>
@if($t)
@if($mine)<p>Ваша команда · {{ App\Enums\Entry::from($mine->status)->label() }} @if($mine->status==='waiting') · Позиция {{ $wait->search(fn($r)=>$r->id===$mine->id)+1 }} @endif<br>
{{ $people->get($mine->id,collect())->contains('user_id',auth()->id())?'Вы в составе':'Вы не включены в состав' }}</p>@else<p>Ваша команда не зарегистрирована.</p>@endif
@if(auth()->user()->leads($t->id)&&App\Services\Booking::window($e))
@if($mine)<x-post url="{{ $base }}/withdraw" :label="$mine->status==='waiting'?'Выйти из листа ожидания':'Отменить регистрацию'" soft/>
@elseif(($size=App\Services\Booking::people($t->id)->count())<cfg('min_team_size'))
<p>{{ __('eco.min',['min'=>cfg('min_team_size')]) }}</p>
@elseif($size>$e->free)
<p>{{ __('eco.space',['required'=>$size,'available'=>$e->free]) }}</p><x-post url="{{ $base }}/wait" label="Встать в лист ожидания"/>
@else<x-post url="{{ $base }}/register" label="Зарегистрировать команду"/>@endif
@endif
@elseif(auth()->check()&&!auth()->user()->admin())<a href="/teams">Найти команду</a>@endif
</section>
<h2>Подтверждённые команды</h2>
@forelse($confirmed as $r)<p>{{ $r->name }} · {{ $people->get($r->id,collect())->count() }} чел.</p>@empty<p>Пока нет команд</p>@endforelse
@can('admin')
<section class="panel"><div class="between"><h2>Управление</h2><a href="{{ $base }}/edit">Редактировать →</a></div>
@if($e->status==='draft')<x-post :url="$base" label="Удалить черновик" soft>@method('DELETE')</x-post>@endif
@php($options=array_intersect_key(App\Enums\Phase::labels(),array_flip(App\Services\Lifecycle::options($e))))
@if($options)<x-post url="{{ $base }}/status" label="Изменить статус"><x-f n="status" l="Новый статус" :options="$options" :value="''" required/><x-f n="comment" l="Комментарий"/><x-f n="reason" l="Причина отмены" hint="При отмене укажите минимум 10 символов"/></x-post>@endif
<h2>Все регистрации</h2><div class="scroll"><table><tr><th>Команда</th><th>Статус</th><th>Состав</th><th>Действие</th></tr>
@foreach($regs as $r)<tr><td>{{ $r->name }}</td><td>{{ App\Enums\Entry::from($r->status)->label() }} <span class="pre">{{ $r->reason }}</span></td><td>{{ $people->get($r->id,collect())->pluck('name')->implode(', ') }}</td><td>
@if($r->active_team&&in_array($e->status,['open','closed']))<x-post url="{{ $base }}/exclude/{{ $r->id }}" label="Исключить" soft><x-f n="reason" l="Причина" required/></x-post>@endif</td></tr>@endforeach</table></div>
@if($e->status==='done')<h2>Присутствие</h2><form method="post" action="{{ $base }}/attendance">@csrf
@foreach($confirmed as $r)<h3>{{ $r->name }}</h3>@foreach($people->get($r->id,[]) as $p)<label><input type="checkbox" name="present[]" value="{{ $p->id }}" @checked($p->present) @disabled(!$canEdit)> {{ $p->name }}</label>@endforeach @endforeach
@if($canEdit)<button>Сохранить отметки</button>@else<p>Доступно только чтение</p>@endif</form>@endif
<h2>История статусов</h2>@foreach($history as $h)<p>{{ localdate($h->created_at) }} · {{ $h->name??'Система' }} · {{ App\Enums\Phase::from($h->previous)->label() }} → {{ App\Enums\Phase::from($h->current_status)->label() }} <span class="pre">{{ $h->comment }}</span></p>@endforeach</section>@endcan</x-layout>
