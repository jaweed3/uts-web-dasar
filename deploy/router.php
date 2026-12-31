<?php
// Satu proses PHP built-in server menyajikan frontend statis dan API.
// Jalankan dari root repo: php -S 127.0.0.1:8080 -t frontend deploy/router.php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';

if (str_starts_with($uri, '/sikandang/api')) {
    require __DIR__ . '/../backend/public/index.php';
    return true;
}

// HTML selalu segar agar perubahan auth/loader tidak tertahan cache browser.
if ($uri === '/' || (str_ends_with($uri, '.html') && is_file(__DIR__ . '/../frontend' . $uri))) {
    $berkas = $uri === '/' ? '/index.html' : $uri;
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    readfile(__DIR__ . '/../frontend' . $berkas);
    return true;
}

if ($uri !== '/' && is_file(__DIR__ . '/../frontend' . $uri)) {
    return false; // file statis frontend
}

http_response_code(404);
echo 'Tidak ditemukan';
return true;
