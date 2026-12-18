@props(['n','l','type'=>'text','value'=>null,'options'=>null,'readonly'=>false,'required'=>false,'hint'=>''])
@php
$id=uniqid('f');
$v=$readonly?$value:old($n,$value??(request()->isMethod('GET')?request($n):null));
if(!is_scalar($v))$v='';
@endphp
<label for="{{ $id }}">{{ $l }} {{ $required?'*':'' }}
@if($options!==null)
<select name="{{ $n }}" id="{{ $id }}" aria-describedby="{{ $id }}-help" @required($required)>
<option value="">{{ $required?'Выберите…':'Все' }}</option>
@foreach($options as $k=>$o)<option value="{{ $k }}" @selected((string)$v===(string)$k)>{{ $o }}</option>@endforeach</select>
@elseif($type==='textarea')
<textarea id="{{ $id }}" name="{{ $n }}" rows="5" aria-describedby="{{ $id }}-help" @required($required)>{{ $v }}</textarea>
@else
<input id="{{ $id }}" name="{{ $n }}" aria-describedby="{{ $id }}-help" type="{{ $type }}" value="{{ $type==='password'||$type==='file'?'':$v }}" @readonly($readonly) @required($required&&!$readonly) {{ $attributes }}>
@endif
<small id="{{ $id }}-help">{{ $hint }} @error($n)<b class="error">{{ $message }}</b>@enderror</small></label>
