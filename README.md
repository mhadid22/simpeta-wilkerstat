# ATLAS — BPS Kabupaten Sorong Selatan

**Arsip Terpadu Layout dan Aktualisasi Spasial** (sebelumnya bernama SIMPETA Wilkerstat).

Aplikasi manajemen peta wilayah kerja statistik (Wilkerstat) berbasis Laravel 13 dan MySQL.

## 1. Instalasi

Kebutuhan: PHP 8.3+ (ekstensi `gd`, `zip`, dan `pdo_mysql`), Composer, MySQL, dan Node 20.19+ atau 22.12+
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

Batas PHP di server: `upload_max_filesize` minimal 20M dan `post_max_size` minimal 25M, karena satu peta
berukuran 2-4 MB sedangkan bawaan PHP hanya 2M.

### Memperbarui instalasi SIMPETA yang sudah ada

Nama database, akun MySQL, dan variabel `SIMPETA_ADMIN_*` tidak berubah.

1. Ubah `APP_NAME=ATLAS` di `.env`. Semua pengguna perlu login ulang sekali.
2. Jalankan `php artisan config:clear`, `php artisan migrate`, dan `npm run build`.
3. Jalankan `php artisan import:wilkerstat` agar provinsi terisi. Tanpa langkah ini filter wilayah kosong.
   Import menimpa data MFD periode yang sama, termasuk yang pernah diubah manual.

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
dan peta — termasuk otomatis membuat struktur `wilayahs` provinsi/kabupaten/kecamatan/desa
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

Kode `idsubsls` di file Excel harus berformat **Text**. Excel hanya menyimpan 15 digit angka, sehingga baris
yang berformat Number dilewati dengan peringatan.

Peta yang diunggah lewat halaman Peta Wilkerstat memakai pola nama yang sama. Peta dengan kode dan periode
yang sama digantikan.

### Unduh Batch Peta

Tersedia untuk Administrator dan Operator di halaman Peta Wilkerstat:

1. Klik **Unduh Batch Peta**, lalu **Unduh Template**.
2. Isi kolom `idsubsls` mulai baris 2, satu kode 16 digit per baris. Saat menempel dari file lain, pilih
   *Paste Values* supaya format Text tidak berubah.
3. Unggah file, periksa hasilnya, lalu klik **Unduh ZIP**. Hasil pemeriksaan berlaku 15 menit.

ZIP memakai peta periode terbaru untuk tiap kode. Batasnya diatur di `.env` lewat `BATCH_MAKS_PETA`
(bawaan 100) dan `BATCH_MAKS_MB` (bawaan 300); batas lain ada di `config/atlas.php`. ZIP dibuat di folder
sementara server, jadi sediakan ruang kosong yang cukup.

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
bisa merepresentasikan provinsi → kabupaten → kecamatan → desa → SLS sekaligus, sesuai kodefikasi
wilayah BPS yang hierarkis. Ini menghindari duplikasi tabel per level wilayah.

**Kontrol akses 3 role** ditangani oleh middleware route `role:...`:

| Aksi di halaman Peta Wilkerstat | Administrator | Operator | Viewer |
|---|:---:|:---:|:---:|
| Lihat, perbesar, dan filter peta | ✓ | ✓ | ✓ |
| Unduh satu peta atau batch | ✓ | ✓ | ✗ |
| Unggah atau hapus peta | ✓ | ✗ | ✗ |

File peta ada di disk privat dan hanya keluar lewat route yang mewajibkan login. Viewer tetap bisa menyimpan
gambar yang tampil di browser (save as atau screenshot); pembatasan unduh tidak mencegah itu.

**Tabel `sampel_kegiatans`** tidak lagi dipakai untuk membatasi akses. Pemilihan peta sesuai sampel dilakukan
lewat template Excel. Tabelnya dipertahankan sampai ada keputusan produk.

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
`resources/js/app.js`, `mfd.js`, `peta.js`), sehingga aplikasi tidak bergantung pada CDN.

## 6. Saran Isi Halaman Beranda

Beranda saat ini menampilkan: statistik ringkas (jumlah wilayah, peta tersimpan, data
MFD, SubSLS yang sudah ada petanya), akses cepat ke 3 fitur utama, dan daftar peta terbaru diunggah.
Beberapa ide tambahan yang bisa dipertimbangkan sesuai peran BPS:
- Progress entri/pemetaan per kecamatan (mirip dashboard SERUTI pada lampiran) —
  berguna khususnya untuk role Viewer (kepala kantor) yang butuh monitoring cepat.
- Pengumuman/linimasa kegiatan sensus/survei yang sedang berjalan (SE2026, Susenas, dst).

## 7. Struktur Tabel Ringkas

| Tabel               | Fungsi                                                      |
|---------------------|--------------------------------------------------------------|
| `satuan_kerjas`      | Data satuan kerja (satker) BPS                               |
| `wilayahs`           | Hierarki wilayah: provinsi → kabupaten → kecamatan → desa → SLS         |
| `users`              | Pengguna + role + satuan kerja + wilayah tugas               |
| `master_file_desas`  | Data MFD per desa, per tahun & semester — kolomnya mengikuti persis struktur export BPS (iddesa, kdkec, nmkec, jml_sls, jml_subsls, status_desa, latitude/longitude, dsb) |
| `master_sub_sls`     | Data SubSLS, anak dari `master_file_desas` — kolomnya mengikuti persis struktur export BPS (idsubsls, nmsls, jumlah_kk, jumlah_bstt, dsb) |
| `peta_wilkerstats`   | File peta (jpeg/pdf, disimpan di `storage/app/private`) per wilayah, tertaut opsional ke `master_sub_sls` lewat `idsubsls` agar pencocokan otomatis saat import bisa dilakukan |
| `sampel_kegiatans`   | Penugasan sampel wilayah ke operator (saat ini tidak dipakai) |
