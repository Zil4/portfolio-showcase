<x-layouts.admin title="Pesan masuk">
    <section class="panel inbox">
        <div class="row">
            <h2>{{ $messages->total() }} pesan{{ $unreadOnly ? ' belum dibaca' : '' }}</h2>
            <a href="{{ route('admin.messages.index', $unreadOnly ? [] : ['unread' => 1]) }}">
                {{ $unreadOnly ? 'Tampilkan semua' : 'Hanya yang belum dibaca' }}
            </a>
        </div>
        <ul>
            @forelse ($messages as $message)
                <li>
                    <div class="description">
                        <h3><a href="{{ route('admin.messages.show', $message) }}">{{ $message->name }}</a></h3>
                        <p>{{ Str::limit($message->message, 100) }}</p>
                        <small>{{ $message->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</small>
                    </div>
                    <span @class(['status', 'live' => ! $message->read_at])>{{ $message->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}</span>
                    <a href="{{ route('admin.messages.show', $message) }}" aria-label="Buka pesan dari {{ $message->name }}">Buka</a>
                </li>
            @empty
                <li>{{ $unreadOnly ? 'Semua pesan sudah dibaca.' : 'Belum ada pesan masuk.' }}</li>
            @endforelse
        </ul>
        @if ($messages->hasPages())
            <div class="row">
                @if ($messages->previousPageUrl())
                    <a href="{{ $messages->previousPageUrl() }}">Sebelumnya</a>
                @endif
                <p>Halaman {{ $messages->currentPage() }} dari {{ $messages->lastPage() }}</p>
                @if ($messages->nextPageUrl())
                    <a href="{{ $messages->nextPageUrl() }}">Berikutnya</a>
                @endif
            </div>
        @endif
    </section>
</x-layouts.admin>
