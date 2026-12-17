@props(['url','label','soft'=>false])
<form method="post" action="{{ $url }}">@csrf{{ $slot }}<button class="{{ $soft?'soft':'' }}">{{ $label }}</button></form>
