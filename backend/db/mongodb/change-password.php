<?php

require_once __DIR__ . '/cli.php';

$username = $argv[1] ?? '';
$passwordLama = $argv[2] ?? '';
$passwordBaru = $argv[3] ?? '';

if ($username === '' || $passwordLama === '' || $passwordBaru === '') {
    fwrite(STDERR, "Pakai: php db/mongodb/change-password.php <username> <password_lama> <password_baru>\n");
    exit(1);
}

if (strlen($passwordBaru) < 8) {
    fwrite(STDERR, "Password baru minimal 8 karakter.\n");
    exit(1);
}

$users = new UserRepository();

if (!$users->changePassword($username, $passwordLama, $passwordBaru)) {
    fwrite(STDERR, "Gagal: username atau password lama salah.\n");
    exit(1);
}

echo "Password untuk {$username} berhasil diganti.\n";