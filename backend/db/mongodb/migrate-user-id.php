<?php

/**
 * Migrasi isolasi data per user.
 *
 * Dokumen lama di pakan, catatan_harian, dan log_stok_pakan belum punya
 * user_id karena dulu semua user melihat data global yang sama. Skrip ini
 * meng-assign dokumen tanpa user_id ke user admin pertama, supaya data
 * demo lama tetap tampil di akun admin dan tidak muncul di akun baru.
 *
 * Idempotent: dokumen yang sudah punya user_id tidak disentuh, jadi aman
 * dijalankan berkali-kali. setup.php menjalankan migrasi yang sama setiap
 * deploy, skrip ini untuk menjalankannya manual bila perlu.
 *
 * Jalankan: php db/mongodb/migrate-user-id.php
 */

require_once __DIR__ . '/cli.php';

$admin = Mongo::collection('users')->findOne(
    ['role' => 'admin'],
    ['sort' => ['_id' => 1]]
);

if ($admin === null) {
    fwrite(STDERR, "Tidak ada user admin. Jalankan setup.php dulu untuk seed admin.\n");
    exit(1);
}

$adminId = (int) $admin['_id'];
echo "Admin pemilik data lama: {$admin['username']} (id $adminId)\n";

foreach (['pakan', 'catatan_harian', 'log_stok_pakan'] as $koleksi) {
    $hasil = Mongo::collection($koleksi)->updateMany(
        ['user_id' => ['$exists' => false]],
        ['$set' => ['user_id' => $adminId]]
    );

    echo "$koleksi: {$hasil->getModifiedCount()} dokumen di-assign ke admin.\n";
}

echo "Migrasi selesai.\n";
