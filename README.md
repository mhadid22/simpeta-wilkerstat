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
berukuran 2-4 MB sedangkan bawaan PHP hanya 2M. Nilai itu juga cukup untuk unggah massal, karena browser mengirim
satu berkas per permintaan. Bila batas PHP lebih kecil dari 20 MB, form unggah mengikuti batas PHP dan menolak berkas
yang lebih besar sebelum dikirim.

### Memperbarui instalasi SIMPETA yang sudah ada

Nama database, akun MySQL, dan variabel `SIMPETA_ADMIN_*` tidak berubah.

1. Ubah `APP_NAME=ATLAS` di `.env`. Semua pengguna perlu login ulang sekali.
2. Jalankan `php artisan config:clear`, `php artisan migrate`, dan `npm run build`.
3. Jalankan `php artisan import:wilkerstat` agar provinsi terisi. Tanpa langkah ini filter wilayah kosong.
   Import menimpa data MFD periode yang sama, termasuk yang pernah diubah manual.

4. Migration juga menghapus tabel `sampel_kegiatans`, yang tidak dipakai lagi. Pastikan isinya kosong
   (`select count(*) from sampel_kegiatans`) sebelum menjalankannya.
5. Migration batch 4 menghapus kolom `nama_kegiatan` dari `peta_wilkerstats` beserta isinya (mis. `WSS`).

## 2. Menjalankan test

Test memakai database terpisah, `simpeta_wilkerstat_test`, yang **isinya dihapus** setiap test berjalan.

```bash
php artisan test
```

## 3. Memperbarui SubSLS dan MFD tiap semester

Administrator memperbarui data lewat menu **Master**. **Urutannya: Master SubSLS dulu, baru Master File Desa.**

1. Di **Master SubSLS**, klik **Unggah File SubSLS** dan pilih file semester baru. File ini menentukan desa dan SubSLS
   yang ada, sekaligus menghitung jumlah SLS, NonSLS, dan SubSLS per desa.
2. Periksa pratinjaunya: jumlah baris baru, berubah, dihapus, dan ditolak.
3. Centang pernyataan, lalu klik **Terapkan**.
4. Ulangi di **Master File Desa** untuk file MFD. File ini hanya melengkapi desa yang sudah ada dengan Status Desa,
   Status Pembentukan, klasifikasi, dan koordinat. Langkah ini tidak wajib, tetapi tanpanya kedua status tampil `-`.

Nama file menentukan periode, dengan pola `{jenis}_{tahun 2 digit}_{semester}_{kode kabupaten}.xlsx`:

| Urutan | File | Halaman | Periode |
|---|---|---|---|
| 1 | `msubsls_26_1_9203.xlsx` | Master SubSLS | 2026 Semester 1 |
| 2 | `mfd_26_1_9203.xlsx` | Master File Desa | 2026 Semester 1 |

- **File SubSLS adalah acuan untuk periodenya.** Desa dan SubSLS yang tidak ada di file dihapus, dan nilai yang pernah
  diubah manual ditimpa. Isian dari MFD pada desa yang bertahan tidak hilang. Periode lain tidak berubah.
- **File MFD tidak membuat atau menghapus desa.** Bila nama kecamatan atau desa berbeda, nama dari MFD yang dipakai.
- Peta dan berkasnya tetap disimpan walau SubSLS-nya dihapus.
- File dengan baris yang ditolak tidak bisa diterapkan, karena baris itu akan dianggap tidak ada di file.
- Beranda membuka periode terbaru, jadi kelengkapan peta mulai dari 0% sampai peta periode baru masuk. Periode lain
  bisa dipilih di Beranda.

### Kolom file

Urutan kolom bebas. Kolom yang tidak disebut di sini diabaikan. Spesifikasinya ada di `App\Support\ImportSubSls` dan
`App\Support\ImportMfd`.

| File | Kolom wajib | Kolom opsional |
|---|---|---|
| SubSLS | `semester`, `idsubsls`, `nmkec`, `nmdesa`, `nmsls`, `jenis`, `jumlah_kk`, `jumlah_bstt`, `jumlah_bsbtt`, `jumlah_bsttk`, `jumlah_bku`, `jumlah_usaha`, `jumlah_muatan` | `kdprov`, `nmprov`, `kdkab`, `nmkab`, `kdsls`, `kdsubsls`, `nama_ketua`, `klas`, `dominan` |
| MFD | `semester`, `iddesa`, `nmkec`, `nmdesa`, `status_desa`, `status_pem` | `kdprov`, `kdkab`, `klas`, `latitude`, `longitude` |

- Sel `idsubsls` harus berformat **Teks**. Excel hanya menyimpan 15 digit angka, jadi sel berformat Angka ditolak.
- Sel `jumlah_*` yang kosong dibaca 0. Isi lain harus bilangan bulat mulai dari 0.
- `kdprov`, `kdkab`, `kdsls`, dan `kdsubsls` yang terisi harus cocok dengan kodenya.
- `jml_sls`, `jml_nonsls`, dan `jml_subsls` di file MFD diabaikan. Jumlah SLS dan NonSLS dihitung dari kode SLS yang
  berbeda di file SubSLS, karena satu SLS bisa terpecah menjadi beberapa SubSLS.
- Nilai `jenis` yang sah: `SLS`, `NONSLS_PEMUKIMAN`, `NONSLS_BUKAN_PEMUKIMAN`, `NONSLS_PERTANIAN`,
  `NONSLS_BUKAN_PERTANIAN`, dan `NONSLS` (dari periode 2025). Daftarnya ada di `MasterSubSls::JENIS`.

Batasnya (5 MB, 5.000 baris) dan kode kabupaten ada di `config/atlas.php`. Di Master SubSLS, administrator juga
bisa mengubah tujuh kolom jumlah per baris.

### Import lewat terminal (MFD, Master SubSLS, dan peta JPG)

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

Perintah ini memakai urutan dan aturan yang sama dengan halaman unggah (SubSLS dulu, lalu MFD), dan **aman dijalankan berulang kali**. Bedanya, baris
yang tidak ada di file dibiarkan kecuali Anda menambahkan `--hapus`. Kalau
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

Baris yang tidak sah dilewati dengan peringatan.

### Unggah Peta massal

Khusus Administrator, di halaman Peta Wilkerstat:

1. Klik **Unggah Peta**, lalu pilih Tahun dan Semester. Satu periode berlaku untuk semua berkas yang dipilih.
2. Pilih atau seret berkas JPG, PNG, atau PDF. Nama file harus diawali kode SubSLS 16 digit, contoh
   `9203140001000100_WSS.jpg`.
3. Klik **Periksa Berkas**. Baru nama dan ukuran berkas yang dikirim, dan tiap berkas mendapat status:

   | Status | Arti |
   |---|---|
   | Baru | Belum ada peta untuk kode itu pada periode yang dipilih |
   | Akan menimpa | Peta lama dan thumbnail-nya dihapus permanen; perlu persetujuan lewat kotak centang |
   | Diabaikan | Kode tidak ada di Master SubSLS pada periode itu. Periode lain tidak dicari |
   | Ditolak | Nama, format, atau ukuran tidak sesuai, atau kodenya ganda di daftar yang sama |

4. Klik **Unggah**. Berkas dikirim satu per satu. Yang gagal tidak menghentikan yang lain dan bisa dicoba lagi.
   **Batal** menghentikan antrean setelah berkas yang sedang dikirim selesai; yang sudah terkirim tetap tersimpan.

Unggah Master SubSLS suatu periode sebelum mengunggah petanya. Batasnya diatur lewat `.env` (`config/atlas.php`):

| Variabel | Bawaan | Batas |
|---|---|---|
| `UNGGAH_PETA_MAKS_BERKAS` | 50 | Berkas per gelombang |
| `UNGGAH_PETA_MAKS_MB` | 20 | MB per berkas; bila dinaikkan, naikkan juga batas PHP |
| `UNGGAH_PETA_MAKS_TOTAL_MB` | 250 | Total MB per gelombang |
| `UNGGAH_PETA_PER_MENIT` | 60 | Berkas per menit per pengguna; di atas itu browser menunggu sendiri lalu melanjutkan |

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

Halaman Master bisa dilihat semua role; mengunggah file dan mengubah jumlah hanya untuk Administrator.

File peta ada di disk privat dan hanya keluar lewat route yang mewajibkan login. Viewer tetap bisa menyimpan
gambar yang tampil di browser (save as atau screenshot); pembatasan unduh tidak mencegah itu.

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
`resources/js/app.js`, `mfd.js`, `subsls.js`, `peta.js`, `login.js`), sehingga aplikasi tidak bergantung pada CDN.

**Mode terang dan gelap** memakai token warna di `resources/css/app.css` (`bg-permukaan`, `text-teks-2`, dan
seterusnya). Pakai token itu di tampilan baru, bukan warna tetap seperti `bg-white`. Pilihan pengguna disimpan
di `localStorage` browser.

**Logo ATLAS** ada di `public/branding/atlas/`. Di `atlas-logo-dark.svg`, warna simbol disamakan dengan
`atlas-symbol-dark.svg` karena versi aslinya tidak terbaca di latar gelap.

**Favicon** dimuat di `resources/views/partials/tema.blade.php`. URL-nya memuat versi dari waktu ubah berkas, jadi browser
mengambil ulang ikon yang diganti. Bila tab masih menampilkan ikon lama, tutup tab itu dan hapus cache situs sekali.

**Ikon** memakai [Lucide](https://lucide.dev) 1.96.0 (lisensi ISC, sebagian ikon dari Feather berlisensi MIT), disalin
sebagai komponen Blade di `resources/views/components/ikon/`. Contoh: `<x-ikon.unduh class="w-5 h-5" />`. Warnanya mengikuti
teks di sekitarnya, dan ukuran bawaannya `w-4 h-4`. Teks lisensinya ada di `LICENSE-lucide.txt` di folder yang sama.

**Komponen isian bersama**: `<x-pilih-berkas>` (pilih berkas dengan seret-dan-lepas) dan `<x-pilih-cari>` (dropdown dengan
pencarian). Skripnya dimuat lewat `app.js`.

## 6. Saran Isi Halaman Beranda

Beranda menampilkan angka satu periode (bawaannya yang terbaru, bisa dipilih), kelengkapan peta per kecamatan,
ringkasan semua periode, dan daftar peta terbaru diunggah.
Beberapa ide tambahan yang bisa dipertimbangkan sesuai peran BPS:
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
