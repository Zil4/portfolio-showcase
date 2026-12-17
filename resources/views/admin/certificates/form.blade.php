<x-layouts.admin :title="$certificate->exists ? 'Edit sertifikat' : 'Tambah sertifikat'">
    <form class="panel editor" method="POST" enctype="multipart/form-data"
          action="{{ $certificate->exists ? route('admin.certificates.update', $certificate) : route('admin.certificates.store') }}">
        @csrf
        @if ($certificate->exists)
            @method('PUT')
        @endif
        @if ($errors->any())
            <div role="alert">
                @foreach ($errors->all() as $message)
                    <p>{{ $message }}</p>
                @endforeach
                <p>Pilih ulang berkas jika diperlukan.</p>
            </div>
        @endif
        <label>Nama pelatihan atau sertifikat
            <input name="title" value="{{ old('title', $certificate->title) }}" maxlength="180" required>
        </label>
        <label>Penerbit
            <input name="issuer" value="{{ old('issuer', $certificate->issuer) }}" maxlength="120" required>
        </label>
        <label>Tahun terbit · opsional
            <input name="year" type="number" min="1900" max="2100" value="{{ old('year', $certificate->year) }}">
        </label>
        <label>Tautan verifikasi resmi · opsional
            <input name="verification_url" type="url" placeholder="https://" maxlength="2048" value="{{ old('verification_url', $certificate->verification_url) }}">
        </label>
        @if ($certificate->file_path)
            <a href="{{ route('certificates.document', $certificate) }}" target="_blank" rel="noopener">Pratinjau dokumen saat ini</a>
            <label class="check"><input type="checkbox" name="remove_document" value="1"> Hapus dokumen saat disimpan</label>
        @endif
        <label>Dokumen opsional · PDF, JPG, PNG atau WebP hingga 5 MB
            <input type="file" name="document" accept="application/pdf,image/jpeg,image/png,image/webp">
        </label>
        <label>Status publikasi
            <select name="is_visible">
                <option value="0">Draf</option>
                <option value="1" @selected(old('is_visible', $certificate->is_visible))>Terbit</option>
            </select>
        </label>
        <p>Dokumen dan tautan yang terbit dapat dibuka siapa saja. Periksa data pribadi sebelum menerbitkan.</p>
        <div class="row">
            <a href="{{ route('admin.certificates.index') }}">Batal</a>
            <button class="primary">Simpan sertifikat</button>
        </div>
    </form>
    @if ($certificate->exists)
        <details class="panel danger">
            <summary>Hapus sertifikat</summary>
            <form method="POST" action="{{ route('admin.certificates.destroy', $certificate) }}">
                @csrf
                @method('DELETE')
                <label class="check"><input type="checkbox" required> Hapus “{{ $certificate->title }}” beserta dokumennya.</label>
                <button class="primary">Hapus permanen</button>
            </form>
        </details>
    @endif
</x-layouts.admin>
