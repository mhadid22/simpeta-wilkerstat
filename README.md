# SIMPETA Wilkerstat — BPS Kabupaten Sorong Selatan

Aplikasi manajemen peta wilayah kerja statistik (Wilkerstat) berbasis Laravel 13 dan MySQL.

## 1. Instalasi

Kebutuhan: PHP 8.3+ (ekstensi `gd` dan `pdo_mysql`), Composer, MySQL, dan Node 20.19+ atau 22.12+
(proyek ini memakai Node 24, lihat `.nvmrc`; jalankan `nvm use`).

```bash
composer install
cp .env.example .env
php artisan key:generate

# buat database MySQL `simpeta_wilkerstat` (utf8mb4) dan akun khusus `simpeta`,
# lalu isi DB_* di .env
php artisan migrate

npm ci
npm run build
php artisan serve
```

Saat mengubah tampilan, jalankan `npm run dev` di terminal lain. Hasil build (`public/build`) tidak
disimpan di Git, jadi `npm run build` wajib dijalankan di setiap komputer atau server.

## 2. Menjalankan test

Test memakai database terpisah, `simpeta_wilkerstat_test`, yang **isinya dihapus** setiap test berjalan.

```bash
php artisan test
```

## 3. Import data nyata (MFD, Master SubSLS, dan peta JPG)

Data BPS berisi nama ketua SLS, jadi folder `database/imports/` **tidak disimpan di Git**. Minta filenya
ke administrator, lalu letakkan di folder itu. Data periode 2025 Semester 2:
- `mfd_25_2_9203.xlsx` — 159 baris data Master File Desa se-Kabupaten Sorong Selatan
- `msubsls_25_2_9203.xlsx` — 438 baris data Master SubSLS se-Kabupaten Sorong Selatan
- `peta/` — 12 file JPG peta wilkerstat (contoh untuk Kecamatan Fokour)

Lalu jalankan satu perintah untuk mengisi semuanya sekaligus (wilayah, MFD, SubSLS,
dan peta — termasuk otomatis membuat struktur `wilayahs` kabupaten/kecamatan/desa
dari kode wilayah yang ada di data):

```bash
php artisan import:wilkerstat
```

Perintah ini **aman dijalankan berulang kali** (pakai `updateOrCreate`), jadi kalau
nanti Anda dapat file MFD/SubSLS periode baru, cukup timpa/tambahkan file di
`database/imports/` lalu jalankan ulang, atau arahkan ke file lain:

```bash
php artisan import:wilkerstat --mfd=database/imports/mfd_26_1_9203.xlsx --subsls=database/imports/msubsls_26_1_9203.xlsx --peta=database/imports/peta_2026_1
```

Peta ditautkan ke periode terbaru tiap SubSLS. Untuk mengimpor peta periode tertentu, tambahkan
`--periode=2025_2`. File disimpan per periode, dan peta revisi dengan nama yang sama menggantikan
yang lama.

**Catatan penting soal data peta:** 12 JPG contoh hanya mewakili sebagian kecil
desa di Kecamatan Fokour (sebagai contoh/uji coba), sementara data MFD & SubSLS
mencakup **seluruh kabupaten** (159 desa, 438 SubSLS). Artinya setelah import,
halaman **Master File Desa** akan langsung terisi penuh, tapi halaman **Peta Wilkerstat**
baru akan menampilkan peta untuk desa-desa di Fokour yang filenya ada. Untuk desa lain,
tinggal tambahkan file JPG dengan pola nama `{idsubsls 16 digit}_WSS.jpg` ke folder
`database/imports/peta/` (atau upload langsung lewat halaman Peta Wilkerstat sebagai
admin) lalu jalankan ulang `import:wilkerstat` jika ditaruh di folder tersebut.

## 4. Akun administrator pertama

Isi `SIMPETA_ADMIN_PASSWORD` di `.env` (minimal 12 karakter), lalu jalankan:

```bash
php artisan db:seed
```

Seeder hanya membuat satu administrator dan tidak mengubah akun yang sudah ada. Setelah berhasil,
kosongkan lagi nilainya di `.env`. Pengguna lain ditambahkan lewat halaman **Pengaturan**. Login
memakai **username**, bukan email.

Untuk mengganti kata sandi pengguna mana pun:

```bash
php artisan pengguna:sandi admin
```

Satuan kerja dan struktur `wilayahs` dibuat otomatis oleh `import:wilkerstat`.

## 5. Arsitektur & Alasan Desain

**Struktur data wilayah** dibuat *self-referencing* (`wilayahs.parent_id`) agar satu tabel
bisa merepresentasikan kabupaten → kecamatan → desa → SLS sekaligus, sesuai kodefikasi
wilayah BPS yang hierarkis. Ini menghindari duplikasi tabel per level wilayah.

**Kontrol akses 3 role** ditangani di dua lapis:
1. Route middleware `role:administrator` untuk halaman/aksi yang memang eksklusif admin
   (upload peta, kelola MFD, halaman Pengaturan).
2. Pengecekan tambahan di controller (mis. operator hanya bisa mengunduh peta dari
   wilayah yang ada di `sampel_kegiatans` miliknya) — ini tidak bisa murni dilakukan lewat
   middleware route karena bergantung pada data (wilayah_id) di record yang diakses.

**Tabel `sampel_kegiatans`** adalah kunci dari kebutuhan "operator hanya melihat/mengunduh
peta sesuai sampel yang didapat". Administrator (lewat halaman lain yang bisa Anda
tambahkan, atau lewat seeding/import) menugaskan kombinasi user + wilayah + kegiatan +
periode ke sini; `PetaWilkerstatController` memfilter berdasarkan tabel ini untuk role
operator.

**Master File Desa & Master SubSLS** dipisah jadi 2 tabel (relasi 1-ke-banyak) karena satu
desa punya banyak SubSLS. Filter tahun/semester di kanan atas otomatis mengambil pilihan
tahun dari data yang sudah pernah diinput admin (`distinct('tahun')`), sesuai permintaan
"berdasarkan isian update terakhir oleh administrator".

**DataTables server-side (Yajra)** dipakai di halaman MFD karena volume data desa+SubSLS
berpotensi besar; server-side processing menghindari beban render tabel besar di browser
dan sudah termasuk pencarian/sorting bawaan.

**Login** memakai **username**, bukan email. Username otomatis diambil dari bagian
sebelum "@" pada email saat admin membuat akun di halaman Pengaturan (`muh.hadid@bps.go.id`
→ username `muh.hadid`), dan dijamin unik lewat `PengaturanController::generateUsername()`
(otomatis menambahkan angka di belakang kalau sudah ada yang pakai, mis. `muh.hadid2`).
Email dibatasi hanya boleh domain `@bps.go.id` atau `@gmail.com` lewat validasi regex di
`StoreUserRequest`. Struktur ini sudah disiapkan untuk diganti ke alur SSO BPS begitu
endpoint resminya tersedia — cukup ganti isi method `login()`, tidak perlu ubah struktur
lain.

**Tailwind, Alpine.js, jQuery, dan DataTables** dibangun lewat Vite (`resources/css/app.css`,
`resources/js/app.js`, `resources/js/mfd.js`), sehingga aplikasi tidak bergantung pada CDN.

## 6. Saran Isi Halaman Beranda

Beranda saat ini menampilkan: statistik ringkas (jumlah wilayah, peta tersimpan, data
MFD, sampel kegiatan), akses cepat ke 3 fitur utama, dan daftar peta terbaru diunggah.
Beberapa ide tambahan yang bisa dipertimbangkan sesuai peran BPS:
- Progress entri/pemetaan per kecamatan (mirip dashboard SERUTI pada lampiran) —
  berguna khususnya untuk role Viewer (kepala kantor) yang butuh monitoring cepat.
- Pengumuman/linimasa kegiatan sensus/survei yang sedang berjalan (SE2026, Susenas, dst).
- Shortcut "sampel kegiatan saya" khusus untuk role Operator agar langsung menuju
  wilayah yang jadi tanggung jawabnya tanpa perlu memilih dropdown dulu.

## 7. Struktur Tabel Ringkas

| Tabel               | Fungsi                                                      |
|---------------------|--------------------------------------------------------------|
| `satuan_kerjas`      | Data satuan kerja (satker) BPS                               |
| `wilayahs`           | Hierarki wilayah: kabupaten → kecamatan → desa → SLS         |
| `users`              | Pengguna + role + satuan kerja + wilayah tugas               |
| `master_file_desas`  | Data MFD per desa, per tahun & semester — kolomnya mengikuti persis struktur export BPS (iddesa, kdkec, nmkec, jml_sls, jml_subsls, status_desa, latitude/longitude, dsb) |
| `master_sub_sls`     | Data SubSLS, anak dari `master_file_desas` — kolomnya mengikuti persis struktur export BPS (idsubsls, nmsls, jumlah_kk, jumlah_bstt, dsb) |
| `peta_wilkerstats`   | File peta (jpeg/pdf, disimpan di `storage/app/private`) per wilayah, tertaut opsional ke `master_sub_sls` lewat `idsubsls` agar pencocokan otomatis saat import bisa dilakukan |
| `sampel_kegiatans`   | Penugasan sampel wilayah ke operator per kegiatan/periode     |
