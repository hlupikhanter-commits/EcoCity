<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">@foreach($links as $path=>$date)<url><loc>{{ url($path) }}</loc>@if($date)<lastmod>{{ $date }}</lastmod>@endif</url>@endforeach</urlset>
