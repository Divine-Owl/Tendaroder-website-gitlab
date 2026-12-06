<?php echo '<?xml version="1.0" encoding="UTF-8"?>'."\n" ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($entries as $entry)
    <url><loc>{!! e($entry['loc']) !!}</loc>@if ($entry['lastmod'])<lastmod>{{ $entry['lastmod'] }}</lastmod>@endif</url>
@endforeach
</urlset>
