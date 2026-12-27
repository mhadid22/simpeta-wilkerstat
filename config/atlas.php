<?php

$kodeKabupaten = '9203'; // provinsi (2 digit) + kabupaten (2 digit)

return [

    // Satu-satunya kabupaten yang diterima oleh halaman unggah MFD dan SubSLS
    'kode_kabupaten' => $kodeKabupaten,

    // Wilayah yang langsung terpilih saat halaman Peta Wilkerstat dibuka tanpa filter
    'wilayah_bawaan' => ['prov' => substr($kodeKabupaten, 0, 2), 'kab' => substr($kodeKabupaten, 2, 2)],

    'peta_per_halaman' => 24,

    // Pilihan tahun saat mengunggah peta
    'tahun_min' => 2020,
    'tahun_maks' => 2100,

    /*
    | Unggah Peta massal. Browser mengirim satu berkas per permintaan secara berurutan, jadi upload_max_filesize
    | cukup sebesar maks_mb dan post_max_size sedikit di atasnya.
    */
    'unggah_peta' => [
        'maks_berkas' => (int) env('UNGGAH_PETA_MAKS_BERKAS', 50),
        'maks_mb' => (int) env('UNGGAH_PETA_MAKS_MB', 20),
        'maks_total_mb' => (int) env('UNGGAH_PETA_MAKS_TOTAL_MB', 250),
        'per_menit' => (int) env('UNGGAH_PETA_PER_MENIT', 60),
    ],

    /*
    | Unduh Batch Peta. Satu peta berukuran 2-4 MB. Bila batas dinaikkan, sesuaikan juga
    | max_execution_time dan ruang folder sementara di server.
    */
    'batch' => [
        'maks_peta' => (int) env('BATCH_MAKS_PETA', 100),
        'maks_mb' => (int) env('BATCH_MAKS_MB', 300),
        'maks_baris' => 1000,
        'maks_excel_kb' => 1024,
        'maks_mb_terekstrak' => 5,
        'menit_berlaku' => 15,
    ],

    // Unggah file Master File Desa dan Master SubSLS
    'unggah_master' => [
        'maks_kb' => 5 * 1024,
        'maks_baris' => 5000,
        'maks_mb_terekstrak' => 12,
        'menit_berlaku' => 15,
    ],

    // Dipakai untuk tanggal pada nama file ZIP
    'zona_waktu' => 'Asia/Jayapura',

];
