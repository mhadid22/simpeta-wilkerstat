<?php

return [

    // Wilayah yang langsung terpilih saat halaman Peta Wilkerstat dibuka tanpa filter
    'wilayah_bawaan' => ['prov' => '92', 'kab' => '03'],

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
        'menit_berlaku' => 15,
    ],

    // Dipakai untuk tanggal pada nama file ZIP
    'zona_waktu' => 'Asia/Jayapura',

];
