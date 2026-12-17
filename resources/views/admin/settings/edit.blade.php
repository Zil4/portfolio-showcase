<x-layouts.admin title="Pengaturan situs">
    <section class="panel editor row security-link">
        <div>
            <h2>Keamanan akun</h2>
            <p>Verifikasi dua langkah {{ auth()->user()->two_factor_secret ? 'aktif' : 'belum aktif' }}.</p>
        </div>
        <a class="primary" href="{{ route('admin.security') }}">Kelola keamanan</a>
    </section>
    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="panel editor site-settings">
        @csrf
        @method('PATCH')
        @if ($errors->any())
            <div role="alert">
                @foreach ($errors->all() as $message)
                    <p>{{ $message }}</p>
                @endforeach
                <p>Pilih ulang berkas jika diperlukan.</p>
            </div>
        @endif
        <h2>Judul dan deskripsi</h2>
        <p>Kosongkan kolom untuk memakai data profil. Halaman proyek memakai ringkasan dan sampul proyek jika tersedia.</p>
        <label>Judul beranda
            <input name="site_title" maxlength="100" value="{{ old('site_title', $profile->site_title) }}" placeholder="{{ $profile->defaultTitle() }}">
        </label>
        <label>Deskripsi situs
            <textarea name="meta_description" rows="3" maxlength="255" placeholder="{{ $profile->defaultDescription() }}">{{ old('meta_description', $profile->meta_description) }}</textarea>
        </label>

        <h2>Ikon dan gambar</h2>
        <label>Favicon · PNG persegi, minimal 32 × 32 piksel, maksimal 512 KB
            <input type="file" name="favicon" accept="image/png">
        </label>
        @if ($profile->favicon_path)
            <label class="check"><input type="checkbox" name="remove_favicon" value="1"> Kembali ke ikon DF</label>
        @endif
        <label>Gambar berbagi · JPG atau PNG hingga 2 MB, disarankan 1200 × 630 piksel
            <input type="file" name="share_image" accept="image/jpeg,image/png">
        </label>
        @if ($profile->share_image_path)
            <label class="check"><input type="checkbox" name="remove_share_image" value="1"> Gunakan foto profil</label>
        @endif

        <h2>Pratinjau beranda</h2>
        <div class="share-preview">
            <img data-preview="share_image" src="{{ $profile->shareImageUrl() }}" data-default="{{ $profile->photoUrl() }}" alt="Gambar berbagi">
            <div>
                <p><img data-preview="favicon" src="{{ $profile->faviconUrl() }}" data-default="{{ asset('portfolio/df.svg') }}" alt=""> {{ request()->getHost() }}</p>
                <h3 id="seo-title">{{ $profile->site_title ?: $profile->defaultTitle() }}</h3>
                <p id="seo-summary">{{ $profile->meta_description ?: $profile->defaultDescription() }}</p>
            </div>
        </div>
        <p>Ini contoh tampilan tautan. Layanan pencarian dan media sosial dapat menampilkan cuplikan berbeda.</p>

        <h2>Media sosial</h2>
        <p>Masukkan alamat lengkap dengan https://. Kosongkan untuk menyembunyikan tautan di bagian bawah situs.</p>
        @foreach ($profile::SOCIALS as $key => $label)
            <label>{{ $label }}
                <input type="url" name="social_links[{{ $key }}]" maxlength="500" placeholder="https://" value="{{ old('social_links.'.$key, $profile->social_links[$key] ?? '') }}">
            </label>
        @endforeach
        <div class="row">
            <a href="{{ route('home') }}">Lihat situs</a>
            <button class="primary">Simpan pengaturan</button>
        </div>
    </form>
</x-layouts.admin>
