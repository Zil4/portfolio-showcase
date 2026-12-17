<x-layouts.admin title="Keahlian">
    <section class="panel">
        <div class="row">
            <h2>{{ $skills->where('is_visible', true)->count() }} dari {{ $skills->count() }} tampil di beranda</h2>
            <a class="primary" href="{{ route('admin.skills.create') }}">Tambah keahlian</a>
        </div>
        <ul class="skill-list">
            @forelse ($skills as $skill)
                <li>
                    <img src="{{ $skill->iconUrl() }}" alt="" width="48" height="48">
                    <div class="description">
                        <h3>{{ $skill->name }}</h3>
                        <p>{{ $skill->description }}</p>
                        <small>Urutan {{ $skill->sort_order }}</small>
                    </div>
                    <span @class(['status', 'live' => $skill->is_visible])>{{ $skill->is_visible ? 'Tampil' : 'Tersembunyi' }}</span>
                    <a href="{{ route('admin.skills.edit', $skill) }}" aria-label="Edit {{ $skill->name }}">Edit</a>
                </li>
            @empty
                <li>Belum ada keahlian.</li>
            @endforelse
        </ul>
        <a href="{{ route('home') }}#skills">Lihat di beranda</a>
    </section>
</x-layouts.admin>
