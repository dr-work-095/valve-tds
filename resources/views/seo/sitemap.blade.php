<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>

<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($urls as $page)
    <url>
        <loc>{{ $page->fullCanonicalUrl() }}</loc>
@if ($page->updated_at)
        <lastmod>{{ $page->updated_at->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
</urlset>
