@props(['profile'])

<footer class="wrap flex flex-wrap items-center justify-between gap-4 py-9">
    <span>© {{ now()->year }} {{ $profile->display_name }}</span>
    @if (array_filter($profile->social_links ?? []))
        <nav class="flex flex-wrap gap-x-5" aria-label="Media sosial">
            @foreach ($profile::SOCIALS as $key => $label)
                @if ($url = $profile->social_links[$key] ?? null)
                    <a class="py-3 font-semibold hover:text-brand" href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $label }}</a>
                @endif
            @endforeach
        </nav>
    @endif
    <button type="button" id="trail-toggle" class="py-3 hover:text-brand" hidden aria-label="Efek kursor">
        Efek kursor · <span></span>
    </button>
    <a class="py-3 hover:text-brand" href="#home">Kembali ke atas</a>
</footer>
