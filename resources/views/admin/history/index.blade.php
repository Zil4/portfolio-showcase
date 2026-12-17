<x-layouts.admin title="Riwayat">
    <section class="panel">
        <div class="row">
            <a href="{{ route('home') }}#about">Lihat di beranda</a>
            <a class="primary" href="{{ route('admin.history.create') }}">Tambah riwayat</a>
        </div>
        @foreach ($kinds as $kind => $label)
            <h2>{{ $label }}</h2>
            <ul class="skill-list">
                @forelse ($groups->get($kind, []) as $entry)
                    <li>
                        <div class="description">
                            <h3>{{ $entry->organization }}</h3>
                            <p>{{ $entry->title }}</p>
                            <small>{{ $entry->period }} · Urutan {{ $entry->sort_order }}</small>
                        </div>
                        <span @class(['status', 'live' => $entry->is_visible])>{{ $entry->is_visible ? 'Tampil' : 'Tersembunyi' }}</span>
                        <a href="{{ route('admin.history.edit', $entry) }}" aria-label="Edit {{ $entry->organization }}">Edit</a>
                    </li>
                @empty
                    <li>Belum ada riwayat.</li>
                @endforelse
            </ul>
        @endforeach
    </section>
</x-layouts.admin>
