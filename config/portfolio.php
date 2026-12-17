<?php

return [
    'admin_production_enabled' => env('ADMIN_PRODUCTION_ENABLED', false) === true,

    'fields' => [
        'data' => 'Analisis data',
        'web' => 'Web development',
        'design' => 'UI/UX',
    ],
    'tools' => [
        'laravel' => ['Laravel', 'Saya membangun sistem rekomendasi buku perpustakaan simulasi dengan Laravel.'],
        'php' => ['PHP', 'Saya menggunakan PHP untuk logika aplikasi perpustakaan dan pemetaan jalan.'],
        'mysql' => ['MySQL', 'Saya menyimpan data koleksi dan transaksi peminjaman buku di MySQL.'],
        'python' => ['Python', 'Saya mempelajari dasar pemrograman Python untuk analisis data.'],
        'googlecolab' => ['Google Colab', 'Saya menggunakan notebook untuk mencoba kode dan melihat hasil analisis data.'],
        'figma' => ['Figma', 'Saya menggunakan Figma untuk menyusun tata letak dan merancang antarmuka.'],
        'flutter' => ['Flutter', 'Saya mempelajari pengembangan antarmuka aplikasi mobile dengan Flutter.'],
        'vscode' => ['VS Code', 'Saya menulis dan meninjau kode aplikasi di Visual Studio Code.'],
    ],
    'projects' => [
        'rekomendasi-buku' => [
            'title' => 'Sistem rekomendasi buku',
            'image' => 'portfolio/rekomendasi.png',
            'disciplines' => ['data', 'web'],
            'field' => 'Laravel, Python, FP-Growth',
            'sections' => [
                'Pola peminjaman' => 'Dalam 240 kelompok simulasi, Ilmu Murni muncul 60 kali. Pada 36 kelompok di antaranya ada buku Sastra.',
                'Rekomendasi koleksi' => 'FP-Growth menemukan pasangan dengan support 15%. Sebanyak 60% kelompok Ilmu Murni juga memuat Sastra. Dalam arah sebaliknya, angkanya 37,5%.',
                'Pengembangan sistem' => 'Python memeriksa hasil terhadap hitungan langsung. Laravel menerapkan filter pada angka asli sebelum membulatkan hasil untuk ditampilkan.',
            ],
        ],
        'simulator-topsis' => [
            'title' => 'Simulator TOPSIS',
            'image' => 'portfolio/ranking.png',
            'disciplines' => ['web', 'design', 'data'],
            'field' => 'PHP, JavaScript, UI/UX',
            'sections' => [
                'Kriteria' => 'Enam judul bersaing berdasarkan frekuensi, rating, tahun, stok dan durasi pinjam.',
                'Interaksi' => 'Pengunjung dapat mengubah bobot dan melihat pengaruhnya terhadap peringkat. Bobot yang valid berjumlah 100%.',
                'Aksesibilitas' => 'Formulir bekerja di server. JavaScript memperbarui hasil tanpa memuat ulang halaman.',
            ],
        ],
    ],
];
