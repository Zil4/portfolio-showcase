<x-layouts.admin title="Sertifikat dan pelatihan">
    <section class="panel">
        <div class="row">
            <h2>{{ $certificates->where('is_visible', true)->count() }} dari {{ $certificates->count() }} terbit</h2>
            <a href="{{ route('certificates.index') }}">Lihat galeri</a>
            <a class="primary" href="{{ route('admin.certificates.create') }}">Tambah sertifikat</a>
        </div>
        <ul class="skill-list">
            @forelse ($certificates as $certificate)
                <li>
                    <div class="description">
                        <h3>{{ $certificate->title }}</h3>
                        <p>{{ $certificate->issuer }} @if ($certificate->year) · {{ $certificate->year }} @endif</p>
                        <small>{{ $certificate->file_path ? 'Dokumen tersedia' : 'Tanpa dokumen' }}</small>
                    </div>
                    <span @class(['status', 'live' => $certificate->is_visible])>{{ $certificate->is_visible ? 'Terbit' : 'Draf' }}</span>
                    <a href="{{ route('admin.certificates.edit', $certificate) }}" aria-label="Edit {{ $certificate->title }}">Edit</a>
                </li>
            @empty
                <li>Belum ada sertifikat atau pelatihan.</li>
            @endforelse
        </ul>
    </section>
</x-layouts.admin>
