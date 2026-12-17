<x-layouts.admin :title="$project->exists ? 'Edit proyek' : 'Tambah proyek'">
    <form class="panel editor" method="POST" enctype="multipart/form-data"
          action="{{ $project->exists ? route('admin.projects.update', $project) : route('admin.projects.store') }}">
        @csrf
        @if ($project->exists)
            @method('PUT')
        @endif
        @if ($errors->any())
            <div role="alert">
                @foreach (array_unique($errors->all()) as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif
        <h2>Informasi proyek</h2>
        <label>Judul proyek
            <input name="title" value="{{ old('title', $project->title) }}" maxlength="120" required>
        </label>
        <label>Deskripsi singkat atau teknologi
            <input name="field" value="{{ old('field', $project->field) }}" maxlength="200" required>
        </label>
        <fieldset>
            <legend>Bidang</legend>
            <div class="choices">
                @foreach (config('portfolio.fields') as $key => $label)
                    <label>
                        <input type="checkbox" name="disciplines[]" value="{{ $key }}"
                               @checked(in_array($key, (array) old('disciplines', session()->hasOldInput() ? [] : $project->disciplines), true))>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        @if ($project->image)
            <img class="cover" src="{{ $project->imageUrl() }}" alt="Sampul saat ini">
        @endif
        <label>Sampul opsional · JPG, PNG atau WebP hingga 2 MB
            <input type="file" name="cover" accept="image/png,image/jpeg,image/webp">
        </label>
        <h2>Studi kasus</h2>
        <div id="sections">
            @foreach (array_values((array) old('sections', $project->sections ?? [[]])) as $index => $section)
                <fieldset class="section">
                    <label>Judul bagian
                        <input name="sections[{{ $index }}][heading]" maxlength="160" value="{{ $section['heading'] ?? '' }}" required>
                    </label>
                    <label>Isi bagian
                        <textarea name="sections[{{ $index }}][text]" rows="4" maxlength="5000" required>{{ $section['text'] ?? '' }}</textarea>
                    </label>
                    <button type="button" data-remove hidden>Hapus bagian</button>
                </fieldset>
            @endforeach
        </div>
        <button type="button" id="add-section" hidden>Tambah bagian</button>
        <div class="overview">
            <label>Urutan tampil
                <input type="number" min="0" max="9999" name="sort_order" value="{{ old('sort_order', $project->sort_order ?? 10) }}" required>
            </label>
            <label>Status
                <select name="is_published">
                    <option value="0">Draf</option>
                    <option value="1" @selected(old('is_published', $project->is_published))>Terbit</option>
                </select>
            </label>
        </div>
        <p>Beranda menampilkan tiga proyek terbit dengan nomor urut terkecil.</p>
        <div class="row">
            <a href="{{ route('admin.projects.index') }}">Batal</a>
            <button class="primary" type="submit">Simpan proyek</button>
        </div>
    </form>
    @if ($project->exists)
        <details class="panel danger">
            <summary>Hapus proyek</summary>
            <form method="POST" action="{{ route('admin.projects.destroy', $project) }}">
                @csrf
                @method('DELETE')
                <label><input type="checkbox" required> Saya ingin menghapus “{{ $project->title }}” secara permanen.</label>
                <button type="submit" class="primary">Hapus permanen</button>
            </form>
        </details>
    @endif
</x-layouts.admin>
