<x-layouts.public title="Pelatihan dan sertifikat">
    <section class="wrap py-12">
        <a class="inline-block pb-6 text-brand" href="{{ route('home') }}#about">Tentang saya</a>
        <h1 class="text-balance text-4xl sm:text-5xl lg:text-6xl">Pelatihan dan sertifikat</h1>
        <nav class="my-8 flex flex-wrap gap-2" aria-label="Filter penerbit">
            @foreach (collect([''])->concat($issuers) as $issuer)
                <a href="{{ route('certificates.index', $issuer === '' ? [] : ['penerbit' => $issuer]) }}"
                   @class(['action wrap-anywhere', 'secondary' => $filter !== $issuer])
                   @if ($filter === $issuer) aria-current="page" @endif>{{ $issuer === '' ? 'Semua' : $issuer }}</a>
            @endforeach
        </nav>
        <div class="grid gap-x-10 md:grid-cols-2">
            @forelse ($certificates as $certificate)
                <article class="min-w-0 wrap-anywhere border-t border-gray-200 py-7">
                    <p class="eyebrow">{{ $certificate->issuer }} @if ($certificate->year) · {{ $certificate->year }} @endif</p>
                    <h2 class="text-2xl leading-tight">{{ $certificate->title }}</h2>
                    @if ($certificate->file_path || $certificate->verification_url)
                        <div class="mt-4 flex flex-wrap gap-3">
                            @if ($certificate->file_path)
                                <a class="action secondary" target="_blank" rel="noopener" href="{{ route('certificates.document', $certificate) }}">Lihat dokumen</a>
                            @endif
                            @if ($certificate->verification_url)
                                <a class="action" target="_blank" rel="noopener noreferrer" href="{{ $certificate->verification_url }}">Verifikasi di penerbit</a>
                            @endif
                        </div>
                    @endif
                </article>
            @empty
                <p>Belum ada entri yang cocok.</p>
            @endforelse
        </div>
    </section>
</x-layouts.public>
