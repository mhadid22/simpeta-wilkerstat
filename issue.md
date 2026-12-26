# Issue: Optimasi SIMPETA Wilkerstat

Tanggal: 27 Desember 2026 · Laravel 13.49.0 · PHP 8.3 · MySQL 9.7 (sebelumnya SQLite)

Data saat diuji: 159 desa, 438 SubSLS, 12 peta, 4 pengguna.

- **Bagian A**: sudah dikerjakan dan diuji.
- **Bagian B**: belum dikerjakan, diurutkan menurut prioritas.

## Ringkasan hasil

| Yang diukur | Sebelum | Sesudah |
|---|---:|---:|
| Data tabel MFD, 100 baris: waktu respons | 48,8 ms | 10,2 ms |
| Data tabel MFD, 100 baris: ukuran respons | 247,9 KB | 79,5 KB |
| Data tabel MFD: jumlah query | 4 | 2 |
| Gambar per kartu peta | 2,1–3,8 MB | 29–112 KB |
| Logo sidebar (dimuat di semua halaman) | 920 KB | 18 KB |
| Logo halaman login | 1,4 MB | 192 KB |

Waktu adalah median 12 permintaan di komputer lokal, tanpa jaringan, diukur di SQLite. Setelah
pindah ke MySQL, data tabel MFD memerlukan 15,3 ms dan halaman lain 1–6 ms. Isi tabel MFD sebelum
dan sesudah identik. Waktu server halaman lain praktis tidak berubah (1–3 ms) karena memang
sudah cepat; perbaikannya ada pada ukuran gambar.

---

## A. Sudah dikerjakan

### A1. [Kritis] Pencarian tabel MFD dapat mengosongkan tabel
- **Masalah:** `yajra/laravel-datatables-oracle` 13.2.0 terkena
  [GHSA-qrxh-g29w-pchr](https://github.com/yajra/laravel-datatables/security/advisories/GHSA-qrxh-g29w-pchr).
  Semua pengguna yang login, termasuk operator, dapat menghapus isi tabel dengan satu
  permintaan pencarian. Terbukti lewat test pada versi lama.
- **Perbaikan:** diperbarui ke 13.4.2. Hanya paket ini yang berubah.

### A2. [Tinggi] Data MFD memuat seluruh SubSLS dan membocorkan nama ketua SLS
- **Masalah:** semua baris SubSLS dimuat hanya untuk menghitung jumlah dan total KK, lalu ikut
  terkirim ke browser semua role, termasuk `nama_ketua`.
- **Perbaikan:** hitungan dilakukan di database (`withCount`, `withSum`), dan hanya kolom yang
  ditampilkan yang dikirim. Berkas: `MasterFileDesaController::data()`.

### A3. [Tinggi] Gambar peta dan logo terlalu besar
- **Masalah:** kartu peta menampilkan file asli A3 300 dpi; logo 1437 px dipakai untuk ikon 32 px.
- **Perbaikan:** thumbnail 640 px dibuat otomatis saat unggah dan import, ditambah `loading="lazy"`.
  Klik kartu dan tombol unduh tetap memakai file asli. Bila thumbnail tidak ada, file asli dipakai.
- Untuk peta lama: `php artisan peta:thumbnail` (tambahkan `--ulang` untuk membuat ulang).

### A4. [Sedang] Index database
- **Masalah:** SQLite, yang dipakai saat itu, tidak membuat index otomatis untuk foreign key,
  sehingga relasi dibaca dengan memindai seluruh tabel.
- **Perbaikan:** migration `2026_12_27_000001_optimize_indexes`.

| Tabel | Ditambah | Dihapus karena sudah tercakup |
|---|---|---|
| `wilayahs` | `parent_id`; `(level, nama_wilayah)` | `level` |
| `master_file_desas` | `wilayah_id`; `(tahun, semester, iddesa)` | `iddesa` |
| `master_sub_sls` | `(master_file_desa_id, jumlah_kk)` | `idsubsls` |
| `peta_wilkerstats` | `(wilayah_id, created_at)`; `created_at`; `master_sub_sls_id` | - |

Dengan data sekarang selisih waktunya kecil; manfaatnya terasa saat periode data bertambah.
Migrate dan rollback sudah diuji di SQLite dan MySQL.

### A5. [Tinggi] Database pindah dari SQLite ke MySQL
- Database aplikasi: `simpeta_wilkerstat`. Database untuk test: `simpeta_wilkerstat_test`
  (isinya dihapus setiap test berjalan).
- Semua data dipindahkan dengan ID yang sama dan dicocokkan baris demi baris: 4 pengguna,
  175 wilayah, 159 MFD, 438 SubSLS, 12 peta. Session tidak dipindahkan, jadi pengguna perlu login ulang.
- `.env.example`, nilai bawaan konfigurasi, dan `phpunit.xml` kini memakai MySQL.
- Aplikasi memakai akun MySQL khusus, `simpeta`, yang hanya dapat mengakses kedua database di atas.
  Kata sandinya ada di `.env`.
- File SQLite lama dan backup-nya sudah dihapus.

### A6. [Sedang] Import data
- Import MFD dan SubSLS kini satu transaksi, sehingga data tidak setengah masuk bila gagal.
- Induk MFD dicari sekali per periode, bukan sekali per baris.
- Peta kini ditautkan ke periode **terbaru**. Sebelumnya bisa tertaut ke periode lama bila
  SubSLS yang sama ada di beberapa periode.
- Import pertama menjadi lebih lama (sekitar 1,0 → 3,3 detik) karena membuat 12 thumbnail.
  Import berikutnya sekitar 0,6 detik (sebelumnya 0,8 detik).

### A7. [Kritis] Adminer dihapus
- `public/adminer.php` dan `public/dbadminer.php` dihapus; kedua alamat kini 404. Keduanya
  sebelumnya dapat dibuka tanpa login SIMPETA, dan `dbadminer.php` melewati pemeriksaan password.
- Bila versi lama sudah terpasang di server, hapus juga kedua file itu di sana.

### A8. [Kritis] File peta dipindahkan ke penyimpanan privat
- **Masalah:** file peta dapat dibuka tanpa login, sehingga batasan sampel operator dapat dilewati.
- **Perbaikan:** peta dan thumbnail kini di `storage/app/private/peta-wilkerstat`. Melihat, thumbnail,
  dan unduh memakai route yang memeriksa login dan sampel operator. Alamat `/storage/...` lama ditolak.
- Browser menyimpan gambar hingga 1 jam, khusus untuk pengguna itu.

### A9. [Rendah] Lainnya
- Dropdown dan daftar pengguna hanya mengambil kolom yang dipakai.
- Lazy loading yang memicu query N+1 menjadi error di luar mode produksi.
- Aturan CSS `x-cloak` ditambahkan supaya modal tidak berkedip saat halaman dimuat.
- `ExampleTest` dan `UserFactory` yang rusak diperbaiki; test baru ditambahkan (total 16 test).

### A10. [Tinggi] Semua paket diperbarui
- Laravel 13.26.1 → 13.49.0, beserta Symfony, Guzzle, PhpSpreadsheet, dan lainnya.
- `composer audit` dan `npm audit` kini tidak melaporkan celah apa pun.

### A11. [Tinggi] Data BPS dikecualikan dari Git
- `database/imports/` masuk `.gitignore` karena berisi nama ketua SLS. File perlu disalin manual ke server.

### A12. [Tinggi] Import penuh berhenti karena kehabisan memori
- **Masalah:** pembuatan thumbnail (A3) dapat melewati batas memori PHP 128 MB saat import penuh,
  sehingga hanya sebagian peta yang masuk.
- **Perbaikan:** memori hasil baca Excel dilepas, dan batas memori dinaikkan sesuai ukuran gambar.
  Gambar di atas 40 juta piksel tidak dibuatkan thumbnail.

### A13. [Sedang] Tombol "Ubah" MFD berfungsi
- Form terisi otomatis dari data yang dipilih. Bila validasi gagal, form terbuka lagi dengan isian
  sebelumnya. Pesan validasi kini juga tampil di semua halaman; sebelumnya tidak pernah ditampilkan.

### A14. [Sedang] Peta PDF tampil
- Kartu PDF memakai penanda "PDF", dan isinya dibuka langsung di dalam modal.

### A15. [Sedang] File peta disimpan per periode
- Lokasi baru: `peta-wilkerstat/{tahun}_{semester}/`. Peta revisi dengan nama yang sama menggantikan
  yang lama. Opsi baru `--periode=2026_1` untuk menentukan periode peta.
- 12 peta yang sudah ada tetap di lokasi lama dan tetap berfungsi. File itu pindah otomatis bila
  peta yang sama diimpor ulang.

### A16. [Sedang] Halaman MFD membuka periode terbaru
- Tanpa pilihan pengguna, yang dibuka adalah tahun dan semester terbaru yang ada datanya.

### A17. [Sedang] Nama tidak lagi disisipkan ke JavaScript
- Nama desa, kegiatan, dan pengguna kini lewat atribut `data-*`, sehingga tanda petik aman dan celah XSS tertutup.

### A18. [Sedang] Aset dibangun dengan Vite, bukan CDN
- Tailwind, Alpine, jQuery, dan DataTables kini dari server sendiri. Tidak ada lagi permintaan ke luar.
- CSS tabel MFD, yang sebelumnya gagal dimuat dari CDN, kini tampil. Warna sedikit lebih cerah karena
  palet Tailwind v4.
- **Perlu:** `npm ci && npm run build` di setiap komputer/server, dengan Node 20.19+ atau 22.12+.

### A19. [Rendah] README disesuaikan
- Langkah pemasangan, test, dan import mengikuti kondisi proyek sekarang.

### A20. [Kritis] Kata sandi awal tidak lagi ada di kode
- Seeder hanya membuat satu administrator dengan kata sandi dari `SIMPETA_ADMIN_PASSWORD` di `.env`,
  dan menolak berjalan bila kosong atau kurang dari 12 karakter. Tiga akun lain dihapus dari seeder.
- Perintah baru `php artisan pengguna:sandi <username>` untuk mengganti kata sandi dan mengeluarkan
  pengguna itu dari semua perangkat.

---

## B. Belum dikerjakan

B3 sengaja ditunda; B4 gugur sejak revisi ATLAS. Nomor lain sudah selesai dan pindah ke bagian A.

### Kritis: selesaikan sebelum dipakai di server

- [ ] **B1. Ganti kata sandi akun yang sudah ada.** Seeder sudah aman (lihat A20), tetapi keempat akun
  lama masih memakai kata sandi yang sama dengan username-nya. Kata sandi `admin` dan `operator` juga
  sudah ada di riwayat Git yang di-push.
  *Cara:* jalankan `php artisan pengguna:sandi <username>` untuk setiap akun.

### Tinggi

- [ ] **B3. Login tanpa batas percobaan.**
  *Saran:* tambahkan rate limit per username dan IP pada `POST /login`.
- [x] **B4. Penugasan sampel belum punya halaman.** Tidak diperlukan lagi: sejak revisi ATLAS semua role
  bisa melihat peta, dan pemilihan peta sesuai sampel memakai template Excel (Unduh Batch Peta).

---

## Penerapan di server

1. Backup database lebih dulu.
2. Buat database MySQL (`utf8mb4`) dan akun khusus yang hanya dapat mengakses database itu, lalu isi
   `DB_*` di `.env`. Jangan memakai `root`.
3. Bila server sudah memiliki data di SQLite, pindahkan datanya setelah `migrate`. Migration hanya
   membuat tabel kosong.
4. Bila server sudah memiliki file peta, pindahkan foldernya:
   `mv storage/app/public/peta-wilkerstat storage/app/private/`
5. Jalankan:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan peta:thumbnail
php artisan optimize
```

Pastikan `.env` berisi `APP_ENV=production` dan `APP_DEBUG=false`. Jalankan ulang
`php artisan optimize` setiap kali `.env`, route, atau view berubah.

Untuk membatalkan index: `php artisan migrate:rollback --step=1`.
