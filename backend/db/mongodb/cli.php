<?php

/**
 * Gerbang bersama script CLI di folder ini: tolak akses non-CLI, pastikan
 * Composer sudah diinstal, lalu muat seluruh kode aplikasi.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Script ini hanya untuk CLI.\n");
}

if (!is_file(dirname(__DIR__, 2) . '/vendor/autoload.php')) {
    fwrite(STDERR, "vendor/autoload.php tidak ditemukan. Jalankan composer install di folder backend.\n");
    exit(1);
}

require_once dirname(__DIR__, 2) . '/src/load.php';
