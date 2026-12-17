<x-layouts.admin title="Kelola proyek">
    <section class="panel">
        <div class="row">
            <input type="search" id="search" aria-label="Cari proyek" placeholder="Cari judul atau teknologi">
            <a class="primary" href="{{ route('admin.projects.create') }}">Tambah proyek</a>
        </div>
        <x-admin.project-list :$projects editable />
        <p id="empty" hidden>Tidak ada hasil pencarian.</p>
    </section>
</x-layouts.admin>
