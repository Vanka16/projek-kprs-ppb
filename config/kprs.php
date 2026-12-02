<?php

return [
    /*
     | Mode demo: tombol "E4 – Batas waktu tercapai" di Admin dapat ditekan sebelum tanggal_selesai
     | masa KPRS (untuk simulasi). Set KPRS_MODE_DEMO=false agar E4 hanya bisa dipicu setelah batas waktu.
     */
    'mode_demo' => env('KPRS_MODE_DEMO', true),

    /*
     | Mode proses: 'to_be' (otomatisasi lane Siakad sesuai pemodelan TO-BE) atau 'as_is' (alur manual lama).
     */
    'mode' => env('KPRS_MODE', 'to_be'),

    /** Batas waktu keputusan Koorprodi atas rekap pengaduan (hari sejak rekap dibuat Siakad). */
    'batas_keputusan_hari' => (int) env('KPRS_BATAS_KEPUTUSAN_HARI', 3),

    /** Siakad menutup masa KPRS otomatis begitu batas waktu terlewati (dipicu scheduler). */
    'tutup_otomatis' => (bool) env('KPRS_TUTUP_OTOMATIS', true),

    /** Pengingat otomatis dikirim N hari sebelum batas masa KPRS. */
    'pengingat_hari' => (int) env('KPRS_PENGINGAT_HARI', 2),
];
