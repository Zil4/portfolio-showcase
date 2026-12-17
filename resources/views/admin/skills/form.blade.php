<x-layouts.admin :title="$skill->exists ? 'Edit keahlian' : 'Tambah keahlian'">
    <form class="panel editor" method="POST" enctype="multipart/form-data"
          action="{{ $skill->exists ? route('admin.skills.update', $skill) : route('admin.skills.store') }}">
        @csrf
        @if ($skill->exists)
            @method('PUT')
        @endif
        @if ($errors->any())
            <div role="alert">
                @foreach ($errors->all() as $message)
                    <p>{{ $message }}</p>
                @endforeach
            </div>
        @endif
        <label>Nama keahlian
            <input name="name" value="{{ old('name', $skill->name) }}" maxlength="60" required>
        </label>
        <label>Deskripsi saat ikon dipilih
            <textarea name="description" rows="3" maxlength="350" required>{{ old('description', $skill->description) }}</textarea>
        </label>
        @php($custom = $skill->exists && $skill->hasUpload())
        @php($choice = old('icon', $custom ? 'keep' : $skill->icon))
        <fieldset>
            <legend>Logo</legend>
            <div class="icon-options">
                @if ($custom)
                    <label>
                        <input type="radio" name="icon" value="keep" @checked($choice === 'keep') required>
                        <img src="{{ $skill->iconUrl() }}" alt="">Logo saat ini
                    </label>
                @endif
                @foreach (config('portfolio.tools') as $key => [$name])
                    <label>
                        <input type="radio" name="icon" value="{{ $key }}" @checked($choice === $key) required>
                        <img src="{{ asset('portfolio/'.$key.'.svg') }}" alt="">{{ $name }}
                    </label>
                @endforeach
            </div>
            <label class="check">
                <input type="radio" name="icon" value="upload" @checked($choice === 'upload') required>
                Unggah logo sendiri
            </label>
            <label>PNG, JPG atau WebP hingga 1 MB
                <input name="upload" type="file" accept="image/png,image/jpeg,image/webp">
            </label>
        </fieldset>
        <div class="overview">
            <label>Urutan tampil
                <input name="sort_order" type="number" min="0" max="9999" required value="{{ old('sort_order', $skill->sort_order ?? 100) }}">
            </label>
            <label>Status
                <select name="is_visible">
                    <option value="0">Tersembunyi</option>
                    <option value="1" @selected(old('is_visible', $skill->is_visible))>Tampil di beranda</option>
                </select>
            </label>
        </div>
        <p>Nomor terkecil tampil lebih dulu. Deskripsi keahlian pertama langsung terlihat saat beranda dibuka.</p>
        <div class="row">
            <a href="{{ route('admin.skills.index') }}">Batal</a>
            <button class="primary">Simpan keahlian</button>
        </div>
    </form>
    @if ($skill->exists)
        <details class="panel danger">
            <summary>Hapus keahlian</summary>
            <form method="POST" action="{{ route('admin.skills.destroy', $skill) }}">
                @csrf
                @method('DELETE')
                <label class="check"><input type="checkbox" required> Hapus “{{ $skill->name }}” secara permanen.</label>
                <button class="primary">Hapus permanen</button>
            </form>
        </details>
    @endif
</x-layouts.admin>
