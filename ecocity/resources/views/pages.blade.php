@if($paginator->hasPages())<nav class="row" aria-label="Страницы">@foreach($elements as $element)
@if(is_array($element))@foreach($element as $number=>$link)<a class="btn soft" @if($number===$paginator->currentPage()) aria-current="page" @endif href="{{ $link }}">{{ $number }}</a>@endforeach @else … @endif
@endforeach</nav>@endif
