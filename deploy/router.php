<?php
// Satu proses PHP built-in server menyajikan frontend statis dan API.
// Jalankan dari root repo: php -S 127.0.0.1:8080 -t frontend deploy/router.php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
$uri = rawurldecode($uri);

$frontendRoot = realpath(__DIR__ . '/../frontend');

if ($frontendRoot === false) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Frontend tidak ditemukan';
    return true;
}

$frontendRoot = rtrim($frontendRoot, DIRECTORY_SEPARATOR);

// API backend (JSON), termasuk 404 JSON untuk endpoint tak dikenal.
if ($uri === '/sikandang/api' || str_starts_with($uri, '/sikandang/api/')) {
    require __DIR__ . '/../backend/public/index.php';
    return true;
}

function sikandang_frontend_file(string $root, string $uri): ?string
{
    $candidate = realpath($root . '/' . ltrim($uri, '/'));

    if ($candidate === false || !is_file($candidate)) {
        return null;
    }

    if ($candidate !== $root && !str_starts_with($candidate, $root . DIRECTORY_SEPARATOR)) {
        return null;
    }

    return $candidate;
}

// Aset statis berversi (?v=N): cache panjang, aman karena URL berubah tiap rilis.
if (str_starts_with($uri, '/assets/')) {
    $berkas = sikandang_frontend_file($frontendRoot, $uri);

    if ($berkas === null) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: no-store');
        echo 'Aset tidak ditemukan';
        return true;
    }

    $types = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'text/javascript; charset=UTF-8',
        'json' => 'application/json; charset=UTF-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'map' => 'application/json; charset=UTF-8',
    ];
    $ext = strtolower(pathinfo($berkas, PATHINFO_EXTENSION));

    header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: ' . (isset($_GET['v'])
        ? 'public, max-age=31536000, immutable'
        : 'public, max-age=300'));
    readfile($berkas);
    return true;
}

// Halaman HTML selalu segar agar perubahan auth/loader tidak tertahan cache browser.
if ($uri === '/' || str_ends_with($uri, '.html')) {
    $berkasUri = $uri === '/' ? '/index.html' : $uri;
    $berkas = sikandang_frontend_file($frontendRoot, $berkasUri);

    if ($berkas !== null) {
        $isNotFound = $berkasUri === '/404.html';
        http_response_code($isNotFound ? 404 : 200);
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store, max-age=0');
        header('X-Content-Type-Options: nosniff');
        readfile($berkas);
        return true;
    }
}

// Route tidak dikenal: tampilkan halaman 404 kustom dengan status HTTP 404.
$notFound = sikandang_frontend_file($frontendRoot, '/404.html');
http_response_code(404);
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

if ($notFound !== null) {
    header('Content-Type: text/html; charset=UTF-8');
    readfile($notFound);
} else {
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Tidak ditemukan';
}

return true;
