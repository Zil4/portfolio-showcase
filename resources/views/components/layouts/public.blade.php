@props(['title', 'profile' => null, 'description' => null, 'image' => null])
@php
    $profile ??= \App\Models\Profile::current();
    $home = request()->routeIs('home');
    $site = $profile->site_title ?: $profile->display_name;
    $pageTitle = $home ? ($profile->site_title ?: $profile->defaultTitle()) : $title.' · '.$site;
    $summary = $description ?: ($profile->meta_description ?: $profile->defaultDescription());
    $preview = $image ?: $profile->shareImageUrl();
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $summary }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" href="{{ $profile->faviconUrl() }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $site }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $summary }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $preview }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $summary }}">
    <meta name="twitter:image" content="{{ $preview }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body id="home">
    <a href="#main" class="sr-only focus:not-sr-only">Lewati ke konten</a>
    <x-navbar :$profile />
    <main id="main">{{ $slot }}</main>
    <x-footer :$profile />
</body>
</html>
