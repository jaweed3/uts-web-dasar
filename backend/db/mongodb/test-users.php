<?php

/**
 * Uji manual UserRepository dari CLI.
 *
 *   php db/mongodb/test-users.php
 *
 * Memakai database dari .env / MONGO_DB. User uji dibuat lalu dibiarkan
 * (username unik per run tidak dipakai, run berikutnya memakai user yang
 * sama dan menguji jalur username ganda). Jalankan di database lokal,
 * bukan production.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Script ini hanya untuk CLI.\n");
}

$autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "vendor/autoload.php tidak ditemukan. Jalankan composer install di folder backend.\n");
    exit(1);
}
require_once $autoload;
require_once dirname(__DIR__, 2) . '/src/config/config.php';
require_once dirname(__DIR__, 2) . '/src/core/Mongo.php';
require_once dirname(__DIR__, 2) . '/src/repository/UserRepository.php';

$users = new UserRepository();
$gagal = 0;

function cek(string $nama, bool $ok): void
{
    global $gagal;
    echo ($ok ? 'OK   ' : 'GAGAL') . " $nama\n";
    if (!$ok) {
        $gagal++;
    }
}

// Admin hasil seed setup.php
cek('admin seed ditemukan', $users->findByUsername('admin') !== null);
cek('login admin password awal', $users->verifyPassword('admin', 'sikandang123') !== null);
cek('login admin password salah ditolak', $users->verifyPassword('admin', 'salah') === null);
cek('login user tidak ada ditolak', $users->verifyPassword('tidak-ada', 'sikandang123') === null);

// Buat user baru, atau pakai yang sudah ada dari run sebelumnya
if ($users->findByUsername('petugas.uji') === null) {
    $baru = $users->create('Petugas.Uji', 'rahasia-uji', 'Petugas Uji', 'petugas');
    cek('buat user baru, username ternormalisasi', $baru['username'] === 'petugas.uji');
} else {
    echo "OK    user uji sudah ada dari run sebelumnya\n";
}

try {
    $users->create('petugas.uji', 'lain', 'Duplikat', 'petugas');
    cek('username ganda ditolak', false);
} catch (UsernameSudahDipakaiException) {
    cek('username ganda ditolak', true);
}

cek('data user tidak membawa password_hash', !isset($users->findByUsername('admin')['password_hash']));

// Ganti password lalu kembalikan, supaya run berikutnya tetap sama
cek('ganti password dengan password lama salah ditolak', $users->changePassword('petugas.uji', 'salah', 'baru') === false);
cek('ganti password berhasil', $users->changePassword('petugas.uji', 'rahasia-uji', 'rahasia-baru') === true);
cek('login password baru', $users->verifyPassword('petugas.uji', 'rahasia-baru') !== null);
cek('kembalikan password uji', $users->changePassword('petugas.uji', 'rahasia-baru', 'rahasia-uji') === true);

echo $gagal === 0 ? "Semua uji users lolos.\n" : "$gagal uji gagal.\n";
exit($gagal === 0 ? 0 : 1);
