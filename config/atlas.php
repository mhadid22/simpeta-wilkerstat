<?php

$kodeKabupaten = '9203'; // provinsi (2 digit) + kabupaten (2 digit)

return [

    // Satu-satunya kabupaten yang diterima oleh halaman unggah MFD dan SubSLS
    'kode_kabupaten' => $kodeKabupaten,

    // Wilayah yang langsung terpilih saat halaman Peta Wilkerstat dibuka tanpa filter
    'wilayah_bawaan' => ['prov' => substr($kodeKabupaten, 0, 2), 'kab' => substr($kodeKabupaten, 2, 2)],

    'peta_per_halaman' => 24,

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
