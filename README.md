# Vocably

Aplikasi belajar kosakata bahasa Inggris lewat cerita, untuk vocably.speakverse.id. Laravel 13, PHP 8.3 ke atas (server memakai 8.4), MariaDB. Tidak perlu Node atau proses build.

Siswa memilih kata, membaca cerita buatan AI, mengerjakan cloze test, lalu menulis bersama AI (Co-Write). Kata menjadi Mastered kalau dijawab benar di cloze test dan dipakai sendiri di Co-Write tanpa saran. Guru menentukan target kata dan mengelola kosakata.

Belum ada di tahap ini: placement test, pre-test dan post-test, treatment, dan panel peneliti.

## Menjalankan di komputer sendiri

    composer install
    cp .env.example .env
    php artisan key:generate
    # isi DB_USERNAME, DB_PASSWORD, dan OPENAI_API_KEY di .env
    php artisan migrate --seed
    php artisan serve

`--seed` mengisi 4.952 kata level A1 sampai C1. Aman dijalankan ulang.

Tes memakai database MariaDB terpisah bernama `vocably_test`:

    php artisan test

## Perintah

| Perintah | Guna |
| --- | --- |
| `php artisan vocably:kode-guru` | Membuat kode untuk pendaftaran guru |
| `php artisan vocably:kode-guru --nonaktifkan=KODE` | Mematikan kode |
| `php artisan vocably:impor-firebase FILE --uji` | Menghitung isi ekspor Firebase tanpa menyimpan |
| `php artisan vocably:impor-firebase FILE` | Memindahkan akun, riwayat, target kata, dan kosakata |

File ekspor dibuat dengan `tools/firebase-export/export_vocably.js`. Password Firebase tidak ikut diekspor, jadi impor membuat password sementara dan menyimpannya di `storage/app/private/`. Bagikan ke pemilik akun lalu hapus file itu. File ekspor berisi data pribadi: jangan masukkan ke repo.

## Memasang di server

1. Arahkan document root domain ke folder `public/`, bukan ke folder repo.
2. Jalankan `composer install --no-dev --optimize-autoloader`.
3. Buat `.env` di server. Untuk produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://vocably.speakverse.id`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=warning`.
4. Jalankan `php artisan key:generate`, `php artisan migrate --seed --force`, lalu `php artisan optimize`.

Untuk pembaruan berikutnya, ulangi langkah 2, lalu `php artisan migrate --force` dan `php artisan optimize`.

## legacy-worker

Kode Cloudflare Worker yang sebelumnya ada di root repo. Aplikasi Laravel tidak memakainya.
