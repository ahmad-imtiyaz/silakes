<?php

/*
|--------------------------------------------------------------------------
| Pengaturan khusus SILAKES
|--------------------------------------------------------------------------
|
| Semua nilai dibaca dari .env agar bisa diatur per server tanpa mengubah kode.
| Panduan pemasangan di hosting: docs/hosting.md.
|
*/

return [

    /*
    | Data demo (akun, kelas, skenario, dan sesi fiktif) untuk uji coba dan pemeriksaan dosen.
    | Di lokal selalu diisi. Di server hanya bila SILAKES_DEMO=true, dan kata sandinya wajib
    | diisi lewat DEMO_PASSWORD (minimal 10 karakter, bukan "password") karena web bisa dibuka publik.
    */
    'demo' => [
        'enabled' => (bool) env('SILAKES_DEMO', false),
        'password' => env('DEMO_PASSWORD'),
    ],

    /*
    | true: minta mesin pencari tidak mengindeks web ini (header X-Robots-Tag).
    | Cocok selama web masih tahap uji coba dengan akun demo.
    */
    'noindex' => (bool) env('SILAKES_NOINDEX', false),

    /*
    | Proxy yang dipercaya (mis. "*" bila hosting/Cloudflare meneruskan permintaan HTTPS).
    | Kosongkan bila server menerima permintaan langsung.
    */
    'trusted_proxies' => env('TRUSTED_PROXIES'),

];
