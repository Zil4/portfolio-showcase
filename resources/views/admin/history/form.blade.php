<x-layouts.admin :title="$entry->exists ? 'Edit riwayat' : 'Tambah riwayat'">
    <form class="panel editor" method="POST"
          action="{{ $entry->exists ? route('admin.history.update', $entry) : route('admin.history.store') }}">
        @csrf
        @if ($entry->exists)
            @method('PUT')
        @endif
        @if ($errors->any())
            <div role="alert"><p>Periksa kolom yang ditandai.</p></div>
        @endif
        <label>Jenis riwayat
            <select id="history-kind" name="kind">
                @foreach ($kinds as $key => $label)
                    <option value="{{ $key }}" @selected(old('kind', $entry->kind) === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @error('kind') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <label>Nama instansi atau kampus
            <input name="organization" value="{{ old('organization', $entry->organization) }}" maxlength="150" required>
            @error('organization') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <label>Jabatan atau program studi
            <input name="title" value="{{ old('title', $entry->title) }}" maxlength="150" required>
            @error('title') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <label>Periode
            <input name="period" value="{{ old('period', $entry->period) }}" maxlength="80" placeholder="Januari 2025 – Sekarang" required>
            @error('period') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <label id="history-gpa">IPK pendidikan · opsional, skala 4
            <input name="gpa" inputmode="decimal" value="{{ old('gpa', $entry->gpa) }}" placeholder="3,50">
            @error('gpa') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <label>Deskripsi
            <textarea name="description" rows="5" maxlength="2000" required>{{ old('description', $entry->description) }}</textarea>
            @error('description') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <div class="overview">
            <label>Urutan dalam kelompok
                <input name="sort_order" type="number" min="0" max="9999" value="{{ old('sort_order', $entry->sort_order ?? 30) }}" required>
                @error('sort_order') <span role="alert">{{ $message }}</span> @enderror
            </label>
            <label>Status
                <select name="is_visible">
                    <option value="0">Tersembunyi</option>
                    <option value="1" @selected(old('is_visible', $entry->is_visible))>Tampil di beranda</option>
                </select>
                @error('is_visible') <span role="alert">{{ $message }}</span> @enderror
            </label>
        </div>
        <p>Nomor terkecil tampil lebih dulu. Ringkasan profil memakai IPK pertama yang terisi dari pendidikan yang tampil.</p>
        <div class="row">
            <a href="{{ route('admin.history.index') }}">Batal</a>
            <button class="primary" type="submit">Simpan riwayat</button>
        </div>
    </form>
    @if ($entry->exists)
        <details class="panel danger">
            <summary>Hapus riwayat</summary>
            <form method="POST" action="{{ route('admin.history.destroy', $entry) }}">
                @csrf
                @method('DELETE')
                <label class="check"><input type="checkbox" required> Hapus riwayat di {{ $entry->organization }} secara permanen.</label>
                <button class="primary">Hapus permanen</button>
            </form>
        </details>
    @endif
</x-layouts.admin>
