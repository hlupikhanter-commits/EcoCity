<x-layout title="Как стать волонтёром"><div class="split"><section><h1>Как стать волонтёром</h1><img class="cover" src="/media/images/volunteer.jpg" alt="Волонтёры EcoCity"><ol><li>Узнайте <a href="/about">о нашей работе</a>.</li><li>Оставьте заявку или <a href="/register">зарегистрируйтесь</a>.</li><li>Создайте команду или присоединитесь к существующей.</li><li>Выберите мероприятие.</li><li>Приходите на акцию вместе с командой.</li></ol></section>
<section class="panel">@auth<h2>Вы уже участник сообщества</h2><a href="/teams">К командам →</a>@else
<h2>Заявка волонтёра</h2><p>Обязательные поля отмечены звёздочкой. Уже есть аккаунт? <a href="/login">Войти</a></p>
<form method="post">@csrf<input hidden tabindex="-1" name="website" autocomplete="off">
<x-f n="name" l="Имя и фамилия" required/><x-f n="email" l="Электронная почта" type="email" required/><x-f n="phone" l="Телефон" hint="+7 (701) 123-45-67" type="tel" required/>
<fieldset><legend>Формат участия *</legend>@foreach(['solo'=>'Индивидуальное участие','team'=>'Участие в составе команды'] as $k=>$l)<label><input type="radio" name="format" required value="{{ $k }}" @checked(old('format','solo')===$k)> {{ $l }}</label>@endforeach @error('format'){{ $message }}@enderror</fieldset>
<x-f n="team" l="Название команды" hint="Для участия в команде"/><x-f n="direction_id" l="Направление" :options="nameMap('directions')" required/>
<fieldset><legend>Удобное время · выберите хотя бы одно *</legend>@foreach(['morning'=>'Будние дни утром','evening'=>'Будние дни вечером','weekend'=>'Выходные дни'] as $k=>$l)<label><input type="checkbox" name="times[]" value="{{ $k }}" @checked(in_array($k,(array)old('times',[])))> {{ $l }}</label>@endforeach @error('times'){{ $message }}@enderror</fieldset>
<x-f n="comment" l="Комментарий" type="textarea" maxlength="1000"/>
<label><input type="checkbox" name="consent" required value="1" @checked(old('consent'))> Согласен на обработку персональных данных *</label>@error('consent'){{ $message }}@enderror
<button>Отправить заявку →</button></form>@endauth</section></div></x-layout>
