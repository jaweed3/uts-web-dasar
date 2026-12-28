<?php

require_once __DIR__ . '/cli.php';

$users = new UserRepository();
$gagal = 0;

$cek = function (string $nama, bool $ok) use (&$gagal): void {
    echo ($ok ? 'OK   ' : 'GAGAL') . " $nama\n";

    if (!$ok) {
        $gagal++;
    }
};

$cek('admin seed ditemukan', $users->findByUsername('admin') !== null);
$cek('login admin password awal', $users->verifyPassword('admin', 'sikandang123') !== null);
$cek('login admin password salah ditolak', $users->verifyPassword('admin', 'salah') === null);
$cek('login user tidak ada ditolak', $users->verifyPassword('tidak-ada', 'sikandang123') === null);

if ($users->findByUsername('petugas.uji') === null) {
    $baru = $users->create('Petugas.Uji', 'rahasia-uji', 'Petugas Uji', 'petugas');
    $cek('buat user baru, username ternormalisasi', $baru['username'] === 'petugas.uji');
} else {
    echo "OK    user uji sudah ada dari run sebelumnya\n";
}

try {
    $users->create('petugas.uji', 'lain', 'Duplikat', 'petugas');
    $cek('username ganda ditolak', false);
} catch (UsernameSudahDipakaiException) {
    $cek('username ganda ditolak', true);
}

$cek('data user tidak membawa password_hash', !isset($users->findByUsername('admin')['password_hash']));

$cek('ganti password dengan password lama salah ditolak', $users->changePassword('petugas.uji', 'salah', 'baru') === false);
$cek('ganti password berhasil', $users->changePassword('petugas.uji', 'rahasia-uji', 'rahasia-baru') === true);
$cek('login password baru', $users->verifyPassword('petugas.uji', 'rahasia-baru') !== null);
$cek('kembalikan password uji', $users->changePassword('petugas.uji', 'rahasia-baru', 'rahasia-uji') === true);

echo $gagal === 0 ? "Semua uji users lolos.\n" : "$gagal uji gagal.\n";
exit($gagal === 0 ? 0 : 1);
