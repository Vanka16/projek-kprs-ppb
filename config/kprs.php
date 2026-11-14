<?php

return [
    /*
     | Mode demo: tombol "E4 – Batas waktu tercapai" di Admin dapat ditekan sebelum tanggal_selesai
     | masa KPRS (untuk simulasi). Set KPRS_MODE_DEMO=false agar E4 hanya bisa dipicu setelah batas waktu.
     */
    'mode_demo' => env('KPRS_MODE_DEMO', true),
];
