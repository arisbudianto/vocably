# Vocably

Aplikasi belajar kosakata bahasa Inggris lewat cerita, untuk vocably.speakverse.id. Laravel 13, PHP 8.3 ke atas (server memakai 8.4), MariaDB. Tidak perlu Node atau proses build.

Siswa memilih kata, membaca cerita buatan AI, mengerjakan cloze test, lalu menulis bersama AI (Co-Write). Kata menjadi Mastered kalau dijawab benar di cloze test dan dipakai sendiri di Co-Write tanpa saran. Guru menentukan target kata dan mengelola kosakata.

Siswa wajib menyelesaikan pre-test sebelum belajar. Guru memilih level soal (A2, B1, B2, C1) dan membuka post-test per prodi dan kelas di menu Tes, lalu mengunduh jawaban sebagai CSV. Pre-test dan post-test seorang siswa memakai 20 butir yang sama dengan urutan berbeda.

Bank soal ada di `database/data/instrumen_tes_v2.json`, disalin utuh dari instrumen peneliti. Isinya tidak boleh diubah atau diparafrasekan. Kunci jawaban tidak ada di repo dan tidak boleh dimasukkan, jadi penskoran dilakukan peneliti dari CSV.

Belum ada di tahap ini: placement test, treatment 4 sesi, dan panel peneliti.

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

## Memasang di server cPanel

1. Buat database MariaDB dan user-nya di cPanel, lalu beri user itu semua izin ke database tersebut.
2. Di Terminal cPanel, clone repo ke luar `public_html`, masuk ke foldernya, lalu jalankan `bash deploy/pasang.sh`. Skrip meminta data database dan kunci API, lalu mengisi tabel.
3. Arahkan document root domain ke folder `public/`, bukan ke folder repo, dan pilih PHP 8.4 untuk domain itu.

Untuk pembaruan: `git pull`, lalu `bash deploy/pasang.sh`. File `.env` yang sudah ada tidak diubah.

Kalau langkah database gagal setelah `.env` dibuat, perbaiki `.env`, lalu jalankan `bash deploy/pasang.sh --isi-kata`.

## legacy-worker

Kode Cloudflare Worker yang sebelumnya ada di root repo. Aplikasi Laravel tidak memakainya.
