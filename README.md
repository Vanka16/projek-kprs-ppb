# SIKPRS Teknik Informatika (Laravel 12 + Tailwind CSS)

Proyek Laravel **utuh** (tinggal `composer install`). Mengikuti alur proses KPRS pada makalah Kelompok 5:
3 pool, 5 lane, 49 elemen (T1–T35, G1–G6, E1–E8), 41 sequence flow, 10 message flow.

## Menjalankan
Syarat: PHP ≥ 8.2 (ekstensi sqlite/pdo_sqlite, mbstring, openssl, ctype, xml, fileinfo) dan Composer.

```bash
cd kprs
composer install
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```
(`.env` dan `database/database.sqlite` sudah disediakan. Untuk MySQL ubah `DB_*` di `.env`.)
Buka http://127.0.0.1:8000 — semua akun berkata sandi `password`:

Seluruh akun hasil seeder (11 akun), kata sandi semuanya `password`:

| No | Peran | Nama | Email | Kata sandi | NIM / NIP | Dosen Wali |
|---|---|---|---|---|---|---|
| 1 | Admin Akademik | Admin Akademik | admin@kprs.test | password | ADM-001 | - |
| 2 | Koorprodi | Koorprodi Teknik Informatika | koorprodi@kprs.test | password | KPR-001 | - |
| 3 | HIMATIF | Pengurus HIMATIF | himatif@kprs.test | password | HMT-001 | - |
| 4 | Dosen Wali | Dosen Wali 1 | dosenwali1@kprs.test | password | DSN-001 | - |
| 5 | Dosen Wali | Dosen Wali 2 | dosenwali2@kprs.test | password | DSN-002 | - |
| 6 | Mahasiswa | Mahasiswa 1 | mahasiswa1@kprs.test | password | 240411100001 | Dosen Wali 1 |
| 7 | Mahasiswa | Mahasiswa 2 | mahasiswa2@kprs.test | password | 240411100002 | Dosen Wali 1 |
| 8 | Mahasiswa | Mahasiswa 3 | mahasiswa3@kprs.test | password | 240411100003 | Dosen Wali 1 |
| 9 | Mahasiswa | Mahasiswa 4 | mahasiswa4@kprs.test | password | 240411100004 | Dosen Wali 2 |
| 10 | Mahasiswa | Mahasiswa 5 | mahasiswa5@kprs.test | password | 240411100005 | Dosen Wali 2 |
| 11 | Mahasiswa | Mahasiswa 6 | mahasiswa6@kprs.test | password | 240411100006 | Dosen Wali 2 |

Tailwind CSS dimuat via Play CDN (`resources/views/partials/head.blade.php`), jadi tidak perlu npm; butuh internet saat membuka halaman.

## Skenario uji cepat
1. mahasiswa1 mengajukan kendala (kelas penuh, Pemrograman Web B) lalu konsultasi perwalian; dosenwali1 meninjau dan memberi arahan; mahasiswa1 mengecek kuota (penuh) dan mengadu ke HIMATIF.
2. himatif menerima pengaduan, mahasiswa1 mengisi form pengaduan, himatif menyusun dan mengirim rekapitulasi.
3. koorprodi menganalisis rekap, memutuskan diterima, memberi rekomendasi; admin mengatur kelas; himatif mengumumkan hasil.
4. mahasiswa1 mengubah KPRS (ganti kelas lama), melapor jika presensi belum sesuai, admin menyinkronkan, dosenwali1 memvalidasi.
5. Penutupan: admin menutup masa KPRS, dosen wali menindaklanjuti, lalu koorprodi dan admin memproses KPRS susulan bila ada.
