# SI-PANTING

**Sistem Informasi Pemantauan Tumbuh Kembang Balita** untuk kegiatan Posyandu.

SI-PANTING membantu kader, bidan, dan orang tua memantau pertumbuhan balita (0–60 bulan) dari hasil pengukuran berat dan panjang/tinggi badan. Aplikasi menghitung Z-score berdasarkan tabel referensi WHO (LMS), menentukan kategori status gizi menurut Permenkes No. 2 Tahun 2020, lalu menampilkannya dalam grafik pertumbuhan.

> **Catatan penting:** SI-PANTING adalah alat bantu **skrining**, bukan alat diagnosis. Hasilnya harus dikonfirmasi oleh tenaga kesehatan. Kategori status gizi sebaiknya dicocokkan sekali lagi dengan dokumen Permenkes asli sebelum dipakai di lapangan.

> **Data demo:** Semua nama dan data pada seeder adalah **fiktif**. Jangan memasukkan data warga atau balita sungguhan ke repository ini.

---

## Fitur

- **Data balita dan wali**: tambah, lihat, dan ubah data balita beserta ibu/wali.
- **Pemeriksaan**: catat pengukuran berat dan panjang/tinggi badan. Z-score dan kategori dihitung otomatis untuk lima indikator (BB/U, PB/U, TB/U, BB/PB, BB/TB).
- **Koreksi pemeriksaan**: data yang salah input dapat dikoreksi dan perubahannya tercatat di riwayat.
- **Grafik pertumbuhan**: kurva pertumbuhan per anak (Chart.js), dengan tampilan khusus untuk tenaga kesehatan dan untuk ibu.
- **Catatan dan edukasi bidan**: bidan dapat menulis, mengubah, menyembunyikan, dan menghapus catatan tindak lanjut.
- **Jadwal Posyandu**: kader mengelola jadwal, semua peran dapat melihatnya.
- **Laporan bulanan**: ringkasan bulanan dan unduhan CSV untuk kader dan bidan.
- **Manajemen akun**: kader membuat akun, mereset password, dan menonaktifkan akun.
- **Keamanan**: pembatasan percobaan login (5 kali per menit), pencatatan audit, dan akses berdasarkan peran.

## Peran pengguna

| Peran | Yang bisa dilakukan |
| --- | --- |
| **Kader** | Mengelola data balita, mencatat dan mengoreksi pemeriksaan, mengelola jadwal dan akun, melihat laporan |
| **Bidan** | Melihat data dan grafik balita, menulis catatan dan edukasi, melihat laporan, menandai anak yang perlu ditinjau |
| **Ibu** | Melihat data, ringkasan status, dan grafik anak sendiri dalam bahasa sederhana (tanpa angka Z-score dan tanpa diagnosis) |

## Teknologi

- PHP 8.2+ dan [Laravel 12](https://laravel.com)
- Blade, CSS sendiri, dan [Chart.js](https://www.chartjs.org) (sudah disertakan di `public/js`)
- Database: SQLite (lokal) atau MySQL/TiDB (produksi)
- Referensi WHO LMS di `database/data/who/lms.csv`
- PHPUnit untuk pengujian

---

## Menjalankan di komputer sendiri

**Prasyarat:** PHP 8.2 atau lebih baru (dengan ekstensi `pdo_sqlite`, `intl`, `zip`) dan [Composer](https://getcomposer.org).

```bash
# 1. Salin proyek
git clone https://github.com/arooxx/Si-Panting.git
cd si-panting

# 2. Pasang dependensi
composer install

# 3. Siapkan konfigurasi
cp .env.example .env          # di Windows PowerShell: copy .env.example .env
php artisan key:generate

# 4. Siapkan database SQLite
touch database/database.sqlite   # di Windows PowerShell: New-Item database/database.sqlite
```

Buka file `.env`, lalu:

- Pastikan `DB_CONNECTION=sqlite`.
- Tambahkan baris `DEMO_PASSWORD=` diikuti password demo pilihan Anda (**minimal 10 karakter**).

Lanjutkan:

```bash
# 5. Buat tabel dan isi data
php artisan migrate
php artisan db:seed --class=ReferenceLmsSeeder   # tabel referensi WHO (wajib)
php artisan db:seed --class=DemoUserSeeder       # akun demo
php artisan db:seed --class=DemoDataSeeder       # balita fiktif (opsional)

# 6. Jalankan
php artisan serve
```

Buka <http://127.0.0.1:8000> lalu masuk dengan salah satu akun demo. Password-nya adalah nilai `DEMO_PASSWORD` yang Anda isi di `.env`.

| Username | Peran |
| --- | --- |
| `bidan.demo` | Bidan |
| `kader1.demo`, `kader2.demo` | Kader |
| `ibu1.demo`, `ibu2.demo` | Ibu |

> `DemoDataSeeder` menolak berjalan jika tabel balita sudah berisi data, supaya data demo tidak tercampur dengan data sungguhan. Jalankan hanya pada database demo.

## Menjalankan pengujian

```bash
php artisan test
```

Pengujian berjalan di SQLite memori dan tidak menyentuh database Anda.

---

## Deploy ke Vercel

Proyek ini disiapkan untuk berjalan di Vercel memakai container (Dockerfile dengan FrankenPHP). Fitur container di Vercel masih berstatus Beta.

1. Push proyek ke GitHub.
2. Di [vercel.com](https://vercel.com): **Add New → Project → Import** repository ini.
3. Isi **Environment Variables** sesuai daftar nama di [`.env.vercel.example`](.env.vercel.example). Beberapa yang penting:
   - `APP_KEY`: buat baru dengan `php artisan key:generate --show`.
   - `APP_URL`: alamat proyek Vercel Anda.
   - `DB_*`: kredensial database MySQL/TiDB. Gunakan database **khusus demo**, bukan database pengembangan.
4. Deploy.
5. Dari komputer Anda, arahkan `.env` sementara ke database demo, lalu jalankan migrasi dan seeder (Vercel tidak menjalankannya otomatis):

   ```bash
   php artisan migrate --force
   php artisan db:seed --class=ReferenceLmsSeeder
   php artisan db:seed --class=DemoUserSeeder
   php artisan db:seed --class=DemoDataSeeder
   ```

Vercel tidak menyimpan file secara permanen, sehingga sesi dan cache memakai database (`SESSION_DRIVER=database`, `CACHE_STORE=database`).

## Keamanan

- **Jangan pernah meng-commit file `.env`.** File ini sudah masuk `.gitignore`. Hanya `.env.example` dan `.env.vercel.example` (tanpa nilai asli) yang boleh ada di repository.
- Password akun demo dibaca dari `DEMO_PASSWORD` dan tidak ditulis di kode.
- Jika kredensial pernah terlanjur ter-commit, anggap sudah bocor dan segera ganti.

## Struktur singkat

```
app/Http/Controllers/     Pengendali tiap fitur (balita, pemeriksaan, jadwal, laporan, dst.)
app/Services/Anthropometry/   Perhitungan Z-score dan kategori status gizi
app/Services/Growth/      Data untuk grafik pertumbuhan
app/Services/Laporan/     Laporan bulanan dan ekspor CSV
database/data/who/        Tabel referensi WHO (LMS)
database/seeders/         Seeder akun dan data demo
resources/views/          Tampilan Blade
tests/                    Pengujian Feature dan Unit
```

## Lisensi

Belum ditentukan. Tambahkan file `LICENSE` jika ingin mengizinkan orang lain memakai ulang kode ini.
