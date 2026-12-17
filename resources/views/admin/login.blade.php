<x-layouts.admin title="Login" :login="true">
    <section class="panel">
        <div class="brand"><strong>DF</strong> Studio portofolio</div>
        <span class="label">Area pemilik</span>
        <h1>Masuk ke admin</h1>
        <p class="hint">Gunakan akun admin untuk mengakses portofolio.</p>
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert">{{ $errors->first() }}</p>
        @endif
        <form method="POST" action="{{ route('admin.login.store') }}">
            @csrf
            <label>Email
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            </label>
            <label>Kata sandi
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <button class="primary" type="submit">Masuk</button>
        </form>
        <a href="{{ route('home') }}">Lihat situs publik</a>
    </section>
</x-layouts.admin>
