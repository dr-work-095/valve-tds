@props([
    'pageKey' => null,
    'fallbackTitle' => 'ValveDesk · Valve datasheets, orders & reports',
    'fallbackDescription' => 'ValveDesk helps industrial valve companies manage datasheets, sales orders, purchase orders, deliveries, and reports in one workspace.',
    'fallbackCanonical' => null,
])

@php
    $seo = $pageKey
        ? \App\Support\SeoManager::forKey($pageKey)
        : \App\Support\SeoManager::forPath(request()->getPathInfo());

    $title = filled($seo?->meta_title) ? $seo->meta_title : $fallbackTitle;
    $description = filled($seo?->meta_description) ? $seo->meta_description : $fallbackDescription;
    $canonical = filled($seo?->canonical_url) ? $seo->canonical_url : ($fallbackCanonical ?? url()->current());
    $robots = filled($seo?->robots) ? $seo->robots : 'index,follow';
    $keywords = $seo?->meta_keywords;
    $ogTitle = filled($seo?->og_title) ? $seo->og_title : $title;
    $ogDescription = filled($seo?->og_description) ? $seo->og_description : $description;
    $ogImage = $seo?->ogImageUrl();
    $schemaJson = filled($seo?->schema_json) ? $seo->schema_json : null;
@endphp

<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
@if (filled($keywords))
    <meta name="keywords" content="{{ $keywords }}">
@endif
<meta name="robots" content="{{ $robots }}">
<link rel="canonical" href="{{ $canonical }}">

<meta property="og:type" content="website">
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:description" content="{{ $ogDescription }}">
<meta property="og:url" content="{{ $canonical }}">
@if ($ogImage)
    <meta property="og:image" content="{{ $ogImage }}">
@endif

<meta name="twitter:card" content="{{ $ogImage ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $ogTitle }}">
<meta name="twitter:description" content="{{ $ogDescription }}">
@if ($ogImage)
    <meta name="twitter:image" content="{{ $ogImage }}">
@endif

@if ($schemaJson)
    <script type="application/ld+json">{!! $schemaJson !!}</script>
@endif
