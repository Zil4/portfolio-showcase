<x-layouts.admin title="Profil publik">
    <form class="panel editor profile-editor" action="{{ route('admin.profile.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PATCH')
        <div class="row">
            <h2>Identitas</h2>
            <a href="{{ route('home') }}">Lihat situs</a>
        </div>
        <p>Perubahan langsung tampil di situs setelah disimpan. Email login tetap sama.</p>
        @if ($errors->any())
            <div role="alert"><p>Periksa kolom yang ditandai dan pilih ulang berkas jika perlu.</p></div>
        @endif
        <div class="profile-media">
            <img src="{{ $profile->photoUrl() }}" alt="Foto profil saat ini" @class(['default-photo' => ! $profile->photo_path])>
            <div>
                <label>Foto profil · JPG, PNG atau WebP hingga 2 MB
                    <input type="file" name="photo" accept="image/png,image/jpeg,image/webp">
                </label>
                @if ($profile->photo_path)
                    <label class="check"><input type="checkbox" name="remove_photo" value="1"> Kembalikan foto awal</label>
                @endif
                @error('photo') <p role="alert">{{ $message }}</p> @enderror
            </div>
        </div>
        <label>Nama tampilan
            <input name="display_name" maxlength="64" value="{{ old('display_name', $profile->display_name) }}" required>
            @error('display_name') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <label>Profesi
            <input name="headline" maxlength="80" value="{{ old('headline', $profile->headline) }}" required>
            @error('headline') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <label>Keterangan di bawah nama
            <input name="subtitle" maxlength="48" value="{{ old('subtitle', $profile->subtitle) }}" required>
            @error('subtitle') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <h2>Perkenalan per bidang</h2>
        <label>Perkenalan · Analisis data
            <textarea name="bio_data" rows="3" maxlength="300" required>{{ old('bio_data', $profile->bio_data) }}</textarea>
            @error('bio_data') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <label>Perkenalan · Web development
            <textarea name="bio_web" rows="3" maxlength="300" required>{{ old('bio_web', $profile->bio_web) }}</textarea>
            @error('bio_web') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <label>Perkenalan · UI/UX
            <textarea name="bio_design" rows="3" maxlength="300" required>{{ old('bio_design', $profile->bio_design) }}</textarea>
            @error('bio_design') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <h2>Tentang saya</h2>
        <label>Judul tentang saya
            <input name="about_title" maxlength="120" value="{{ old('about_title', $profile->about_title) }}" required>
            @error('about_title') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <label>Tentang saya
            <textarea name="about" rows="6" maxlength="2000" required>{{ old('about', $profile->about) }}</textarea>
            @error('about') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <h2>Lokasi dan kontak</h2>
        <label>Lokasi
            <input name="location" maxlength="100" value="{{ old('location', $profile->location) }}" required>
            @error('location') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <label>Lokasi singkat di foto
            <input name="location_short" maxlength="30" value="{{ old('location_short', $profile->location_short) }}" required>
            @error('location_short') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <label>Email publik
            <input name="email" type="email" maxlength="150" value="{{ old('email', $profile->email) }}" required>
            @error('email') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <label>WhatsApp dengan kode negara
            <input name="whatsapp" type="tel" inputmode="numeric" pattern="[1-9][0-9]{7,14}" maxlength="15" value="{{ old('whatsapp', $profile->whatsapp) }}" required>
            @error('whatsapp') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <label>Pesan pada bagian kontak
            <textarea name="availability" rows="3" maxlength="250" required>{{ old('availability', $profile->availability) }}</textarea>
            @error('availability') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <h2>CV untuk pengunjung</h2>
        <p>PDF ini dapat diunduh siapa saja. Pastikan isinya siap dibagikan.</p>
        @if ($profile->cv_path)
            <a href="{{ route('profile.cv') }}">Unduh CV saat ini</a>
            <label class="check"><input type="checkbox" name="remove_cv" value="1"> Hapus CV dari situs</label>
        @endif
        <label>File CV · PDF hingga 5 MB
            <input type="file" name="cv" accept="application/pdf">
            @error('cv') <span role="alert">{{ $message }}</span> @enderror
        </label>
        <div class="row">
            <a href="{{ route('admin.dashboard') }}">Batal</a>
            <button class="primary" type="submit">Simpan profil</button>
        </div>
    </form>
</x-layouts.admin>
