<x-layouts.admin title="Keamanan akun">
    <section class="panel editor account-security">
        <div class="row">
            <h2>Verifikasi dua langkah</h2>
            <strong class="label">{{ $active ? 'Aktif' : 'Belum aktif' }}</strong>
        </div>
        @if ($errors->any())
            <p role="alert">{{ $errors->first() }}</p>
        @endif

        @if ($codes)
            <h3>Simpan kode pemulihan</h3>
            <p>Kode ini hanya ditampilkan sekali. Simpan di pengelola kata sandi atau di tempat aman yang terpisah dari HP. Setiap kode bisa dipakai satu kali saat aplikasi autentikator tidak tersedia.</p>
            <ul class="recovery-list" aria-label="Kode pemulihan">
                @foreach ($codes as $code)
                    <li><code>{{ $code }}</code></li>
                @endforeach
            </ul>
            <a class="primary" href="{{ route('admin.security') }}">Saya sudah menyimpan kode</a>
        @elseif ($active)
            <p>Setiap kali masuk, gunakan kata sandi lalu kode dari aplikasi autentikator. Tersisa <strong>{{ $remaining }} kode pemulihan</strong>.</p>
            @foreach (['regenerate' => 'Ganti kode pemulihan', 'disable' => 'Nonaktifkan verifikasi dua langkah'] as $action => $label)
                @continue($action === 'disable' && ! auth()->user()->can('disable-admin-two-factor'))
                <details>
                    <summary>{{ $label }}</summary>
                    <p>{{ $action === 'regenerate' ? 'Semua kode pemulihan lama akan diganti dengan delapan kode baru.' : 'Setelah dinonaktifkan, siapa pun yang memiliki kata sandi bisa masuk. Kode pemulihan juga tidak berlaku lagi.' }}</p>
                    <form method="POST" action="{{ route('admin.security.update') }}">
                        @csrf
                        <input type="hidden" name="action" value="{{ $action }}">
                        <label>Kata sandi saat ini
                            <input name="password" type="password" autocomplete="current-password" required>
                        </label>
                        <label>Kode autentikator baru atau kode pemulihan
                            <input name="verification_code" autocomplete="one-time-code" maxlength="32" spellcheck="false" required>
                        </label>
                        <button type="submit" class="primary">{{ $label }}</button>
                    </form>
                </details>
            @endforeach
        @elseif ($secret)
            <div class="enroll">
                <img width="256" height="256" src="{{ $qr }}" alt="QR untuk menambahkan akun ke autentikator">
                <div>
                    <h3>Hubungkan autentikator</h3>
                    <p>Tambahkan akun di Google Authenticator atau aplikasi sejenis. Pindai QR ini dalam 10 menit. Jangan bagikan gambar atau kuncinya.</p>
                    <details>
                        <summary>Masukkan kunci secara manual</summary>
                        <p>Pilih kode berbasis waktu (TOTP).</p>
                        <code>{{ $secret }}</code>
                    </details>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.security.update') }}">
                @csrf
                <label>Kode 6 digit dari aplikasi
                    <input name="verification_code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
                </label>
                <div class="row">
                    <button type="submit" class="primary" name="action" value="confirm">Verifikasi dan aktifkan</button>
                    <button type="submit" name="action" value="cancel" formnovalidate>Batalkan</button>
                </div>
            </form>
        @else
            <p>Tambahkan kode dari aplikasi autentikator di HP setelah kata sandi. Siapkan HP dan tempat aman untuk menyimpan kode pemulihan.</p>
            <form method="POST" action="{{ route('admin.security.update') }}">
                @csrf
                <input type="hidden" name="action" value="start">
                <label>Kata sandi saat ini
                    <input name="password" type="password" autocomplete="current-password" required>
                </label>
                <button type="submit" class="primary">Siapkan autentikator</button>
            </form>
        @endif
    </section>
    <a class="security-back" href="{{ route('admin.settings.edit') }}">Kembali ke pengaturan</a>
</x-layouts.admin>
