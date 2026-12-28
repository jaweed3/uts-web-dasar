<?php

/**
 * Data seed awal, sama dengan isi 02_seed.sql versi MariaDB.
 *
 * Dipakai setup.php hanya kalau koleksi tujuannya masih kosong.
 * Password admin bisa dioverride lewat env SIKANDANG_ADMIN_PASSWORD
 * sebelum setup pertama kali dijalankan.
 */

return [
    'pakan' => [
        ['_id' => 1, 'nama_pakan' => 'Konsentrat', 'stok_kg' => 100.0],
        ['_id' => 2, 'nama_pakan' => 'Bekatul', 'stok_kg' => 40.0],
        ['_id' => 3, 'nama_pakan' => 'Jagung Giling', 'stok_kg' => 75.0],
    ],
    'admin' => [
        'username' => 'admin',
        'nama' => 'Administrator',
        'role' => 'admin',
        'password_default' => 'sikandang123',
    ],
];
