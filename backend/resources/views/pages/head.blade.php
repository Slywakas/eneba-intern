<title>{{ $page->title }}</title>
{{-- The app removes everything marked data-page when the visitor moves to another page. --}}
@if ($page->path === null)
    <meta name="robots" content="noindex" data-page />
@else
    @php($url = config('app.url').$page->path)
    <meta name="description" content="{{ $page->description }}" data-page />
    <link rel="canonical" href="{{ $url }}" data-page />
    <meta property="og:type" content="website" data-page />
    <meta property="og:site_name" content="Raktas" data-page />
    <meta property="og:title" content="{{ $page->title }}" data-page />
    <meta property="og:description" content="{{ $page->description }}" data-page />
    <meta property="og:url" content="{{ $url }}" data-page />
    <meta property="og:image" content="{{ config('app.url') }}/og-image.png" data-page />
    <meta property="og:image:width" content="1200" data-page />
    <meta property="og:image:height" content="630" data-page />
    <meta name="twitter:card" content="summary_large_image" data-page />
@endif
@if ($page->markdownPath)
    <link rel="alternate" type="text/markdown" href="{{ $page->markdownPath }}" data-page />
@endif
<link rel="describedby" type="text/markdown" href="/llms.txt" />
@if (config('services.google.site_verification'))
    <meta name="google-site-verification" content="{{ config('services.google.site_verification') }}" />
@endif
@foreach ($page->structuredData as $item)
    <script type="application/ld+json" data-page>{!! App\Services\Pages\PageRenderer::json(['@context' => 'https://schema.org', ...$item]) !!}</script>
@endforeach
@if ($page->preload)
    <script type="application/json" id="preload">{!! App\Services\Pages\PageRenderer::json($page->preload) !!}</script>
@endif
