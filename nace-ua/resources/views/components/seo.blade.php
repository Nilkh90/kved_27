@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'robots' => 'index, follow, max-snippet:-1, max-image-preview:large',
    'type' => 'website',
])

@php
    $title = trim((string) $title) !== '' ? $title : 'Довідник КВЕД-2010 і NACE 2.1-UA | kved.biz.ua';
    if (! str_contains($title, 'kved.biz.ua') && mb_strlen($title) < 52) {
        $title .= ' | kved.biz.ua';
    }
    $description = trim((string) $description) !== '' ? $description : 'Безкоштовний довідник кодів КВЕД-2010 і нової класифікації NACE 2.1-UA з офіційною таблицею відповідності Держстату.';
    $canonical = $canonical ?: url()->current();
@endphp

<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
<meta name="robots" content="{{ $robots }}">
<link rel="canonical" href="{{ $canonical }}">

<meta property="og:type" content="{{ $type }}">
<meta property="og:site_name" content="kved.biz.ua">
<meta property="og:locale" content="uk_UA">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ asset('og-image.png') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
