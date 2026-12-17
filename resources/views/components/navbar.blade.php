@props(['profile'])

<header class="site-header">
    <div class="wrap mast">
        <a class="brand" href="{{ route('home') }}">
            <b aria-hidden="true">{{ $profile->initials() }}</b>
            <span>{{ $profile->display_name }}<small>{{ $profile->subtitle }}</small></span>
        </a>
        <button type="button" class="menu-toggle" hidden aria-controls="main-links" aria-expanded="false">
            <span class="menu-icon" aria-hidden="true"></span> Menu
        </button>
        <nav id="main-links" class="links" aria-label="Navigasi utama">
            <a href="{{ route('home') }}#home" @class(['active' => request()->routeIs('home')])>Beranda</a>
            <a href="{{ route('home') }}#skills">Keahlian</a>
            <a href="{{ route('home') }}#work" @class(['active' => request()->routeIs('projects.*')])>Karya</a>
            <a href="{{ route('data-lab') }}" @if(request()->routeIs('data-lab', 'data-lab.*')) class="active" aria-current="page" @endif>Data Lab</a>
            <a href="{{ route('home') }}#about">Tentang</a>
            <a href="{{ route('certificates.index') }}" @if(request()->routeIs('certificates.*')) class="active" aria-current="page" @endif>Sertifikat</a>
        </nav>
        <a href="{{ route('home') }}#contact" class="action">Kontak</a>
    </div>
</header>
