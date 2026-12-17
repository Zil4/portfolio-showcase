@props(['title', 'login' => false])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · Admin Dara Fajar</title>
    @fonts
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body>
    @if ($login)
        <main class="login">{{ $slot }}</main>
    @else
        <svg class="studio-icons" aria-hidden="true" width="0" height="0">
            <symbol id="icon-dashboard" viewBox="0 0 24 24"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/></symbol>
            <symbol id="icon-profile" viewBox="0 0 24 24"><path d="M16 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 21a8 6 0 0 1 16 0"/></symbol>
            <symbol id="icon-projects" viewBox="0 0 24 24"><path d="M3 7V5a2 2 0 0 1 2-2h5l3 3h6a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7ZM3 10h18"/></symbol>
            <symbol id="icon-skills" viewBox="0 0 24 24"><path d="m12 3 10 5-10 5L2 8zM2 12l10 5 10-5M2 16l10 5 10-5"/></symbol>
            <symbol id="icon-history" viewBox="0 0 24 24"><path d="M4 7a9 9 0 1 1-1 9M4 3v5h5M12 7v6l3 2"/></symbol>
            <symbol id="icon-certificates" viewBox="0 0 24 24"><path d="M19 9a7 7 0 1 1-14 0 7 7 0 0 1 14 0ZM8 15l-1 7 5-3 5 3-1-7M10 9l1.5 1.5L15 7"/></symbol>
            <symbol id="icon-messages" viewBox="0 0 24 24"><path d="M5 4h14q2 0 2 2v11q0 2-2 2H5q-2 0-2-2V6q0-2 2-2ZM3 7l9 6 9-6"/></symbol>
            <symbol id="icon-settings" viewBox="0 0 24 24"><path d="M3 7h4m6 0h8M3 17h9m6 0h3M13 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM18 17a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></symbol>
            <symbol id="icon-home" viewBox="0 0 24 24"><path d="M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0ZM2 12h20M12 2q-8 10 0 20 8-10 0-20Z"/></symbol>
            <symbol id="icon-logout" viewBox="0 0 24 24"><path d="M12 2v9M6 5a9 9 0 1 0 12 0"/></symbol>
            <symbol id="icon-rail" viewBox="0 0 24 24"><path d="M5 4h14q2 0 2 2v12q0 2-2 2H5q-2 0-2-2V6q0-2 2-2ZM9 4v16"/></symbol>
            <symbol id="icon-moon" viewBox="0 0 24 24"><path d="M21 14a9.5 9.5 0 0 1-11-11A9.5 9.5 0 1 0 21 14Z"/></symbol>
            <symbol id="icon-sun" viewBox="0 0 24 24"><path d="M17 12a5 5 0 1 1-10 0 5 5 0 0 1 10 0ZM12 2v2m0 16v2M2 12h2m16 0h2M5 5l1 1m12 12 1 1M5 19l1-1M18 6l1-1"/></symbol>
        </svg>
        <div class="shell">
            <aside>
                <div class="studio-bar">
                    <a class="brand" aria-label="Studio portofolio" href="{{ route('admin.dashboard') }}"><strong>DF</strong><span>Studio portofolio</span></a>
                    <button type="button" id="rail-toggle" hidden aria-controls="studio-links" aria-expanded="true" aria-label="Ringkas sidebar">
                        <svg aria-hidden="true" class="glyph"><use href="#icon-rail"/></svg>
                    </button>
                    <button type="button" id="studio-toggle" aria-expanded="false" aria-controls="studio-links" hidden>Menu</button>
                </div>
                <nav id="studio-links" aria-label="Admin">
                    @foreach (['admin.dashboard' => 'Dashboard', 'admin.profile.edit' => 'Profil', 'admin.projects.index' => 'Proyek', 'admin.skills.index' => 'Keahlian', 'admin.history.index' => 'Riwayat', 'admin.certificates.index' => 'Sertifikat', 'admin.messages.index' => 'Pesan masuk', 'admin.settings.edit' => 'Pengaturan'] as $route => $label)
                        @if (in_array($route, ['admin.profile.edit', 'admin.messages.index']))
                            <span class="nav-group">{{ $route === 'admin.profile.edit' ? 'Konten' : 'Administrasi' }}</span>
                        @endif
                        <a href="{{ route($route) }}" aria-label="{{ $label }}" @if(request()->routeIs(Str::replaceLast('.index', '.*', $route))) aria-current="page" @endif>
                            <svg aria-hidden="true" class="glyph"><use href="#icon-{{ explode('.', $route)[1] }}"/></svg> <span>{{ $label }}</span>
                        </a>
                    @endforeach
                    <a href="{{ route('home') }}" aria-label="Lihat situs"><svg aria-hidden="true" class="glyph"><use href="#icon-home"/></svg> <span>Lihat situs</span></a>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" aria-label="Keluar"><svg aria-hidden="true" class="glyph"><use href="#icon-logout"/></svg> <span>Keluar</span></button>
                    </form>
                </nav>
                <div class="owner" title="{{ auth()->user()->name }}">
                    <span class="avatar" aria-hidden="true">{{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}</span>
                    <b>{{ auth()->user()->name }}</b>
                    <small>Administrator</small>
                </div>
            </aside>
            <main>
                <header>
                    <div>
                        <span class="label">{{ request()->routeIs('admin.dashboard') ? now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y') : 'Panel admin' }}</span>
                        <h1>{{ $title }}</h1>
                    </div>
                    <div class="row header-actions">
                        @if (request()->routeIs('admin.dashboard'))
                            <a class="primary" href="{{ route('admin.projects.create') }}">Tambah proyek</a>
                        @endif
                        <button type="button" id="theme"><svg aria-hidden="true" class="glyph"><use href="#icon-moon"/></svg><svg aria-hidden="true" class="glyph"><use href="#icon-sun"/></svg><span>Mode gelap</span></button>
                    </div>
                </header>
                @if (session('status'))
                    <p class="hint" role="status">{{ session('status') }}</p>
                @endif
                {{ $slot }}
            </main>
        </div>
    @endif
</body>
</html>
