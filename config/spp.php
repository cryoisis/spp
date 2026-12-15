<?php

return [
    'nama_aplikasi' => 'Sistem Informasi Pembayaran SPP',
    'nama_lembaga' => 'MIC Kota Samarinda',

    /*
    |--------------------------------------------------------------------------
    | Batas ukuran dokumen
    |--------------------------------------------------------------------------
    |
    | Batas maksimum per berkas dalam kilobyte (default 1 MB). Dapat diubah
    | melalui variabel lingkungan SPP_MAX_DOKUMEN_KB.
    |
    */
    'max_dokumen_kb' => (int) env('SPP_MAX_DOKUMEN_KB', 1024),

    'ekstensi_dokumen' => ['jpg', 'jpeg', 'png', 'pdf'],
];
