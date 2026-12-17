<x-layouts.admin title="Detail pesan">
    <article class="panel inbox">
        <div class="row">
            <a href="{{ route('admin.messages.index') }}">Semua pesan</a>
            <span class="status">{{ $message->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}</span>
        </div>
        <h2>{{ $message->name }}</h2>
        <p>{{ $message->email }}</p>
        <small>{{ $message->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</small>
        <p class="message-body">{{ $message->message }}</p>
        <div class="row">
            <a class="primary" href="mailto:{{ $message->email }}">Balas via email</a>
            <form method="POST" action="{{ route('admin.messages.update', $message) }}">
                @csrf
                @method('PATCH')
                <button name="read" value="{{ $message->read_at ? 0 : 1 }}">
                    {{ $message->read_at ? 'Tandai belum dibaca' : 'Tandai sudah dibaca' }}
                </button>
            </form>
        </div>
    </article>
    <details class="panel danger">
        <summary>Hapus pesan</summary>
        <form method="POST" action="{{ route('admin.messages.destroy', $message) }}">
            @csrf
            @method('DELETE')
            <label class="check"><input type="checkbox" name="confirm" required> Hapus pesan ini secara permanen.</label>
            <button class="primary">Hapus permanen</button>
        </form>
    </details>
</x-layouts.admin>
