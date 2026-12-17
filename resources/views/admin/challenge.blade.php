<x-layouts.admin title="Verifikasi dua langkah" :login="true">
    <section class="panel">
        <div class="brand"><strong>DF</strong> Studio portofolio</div>
        <span class="label">Langkah 2 dari 2</span>
        <h1>Verifikasi masuk</h1>
        <p class="hint">Masukkan 6 digit dari aplikasi autentikator atau satu kode pemulihan. Selesaikan dalam 5 menit.</p>
        @if ($errors->any())
            <p role="alert">{{ $errors->first() }}</p>
        @endif
        <form method="POST" action="{{ route('admin.challenge.verify') }}">
            @csrf
            <label>Kode verifikasi
                <input name="verification_code" autocomplete="one-time-code" autocapitalize="characters" maxlength="32" spellcheck="false" autofocus required>
            </label>
            <button type="submit" class="primary">Verifikasi dan masuk</button>
        </form>
        <a href="{{ route('admin.login') }}">Kembali ke halaman masuk</a>
    </section>
</x-layouts.admin>
