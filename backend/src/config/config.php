<?php

function loadEnv(string $path): array
{
    $env = [];

    if (!is_file($path)) {
        return $env;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $baris) {
        $baris = trim($baris);

        if ($baris === '' || str_starts_with($baris, '#')) {
            continue;
        }

        $pecah = explode('=', $baris, 2);
        if (count($pecah) !== 2) {
            continue;
        }

        $env[trim($pecah[0])] = trim($pecah[1], " \t\n\r\0\x0B\"'");
    }

    return $env;
}

function config(): array
{
    static $cache = null;

    if ($cache === null) {
        $cache = loadEnv(dirname(__DIR__, 2) . '/.env');

        // Environment variable asli (dari server/hosting) menang atas .env,
        // supaya deploy tidak wajib membawa file .env.
        foreach (['MONGO_URI', 'MONGO_DB', 'PORT', 'GOOGLE_CLIENT_ID', 'GOOGLE_CLIENT_SECRET', 'GOOGLE_REDIRECT_URI'] as $kunci) {
            $dariEnv = getenv($kunci);
            if ($dariEnv !== false && $dariEnv !== '') {
                $cache[$kunci] = $dariEnv;
            }
        }

        $cache['MONGO_URI'] = $cache['MONGO_URI'] ?? 'mongodb://127.0.0.1:27017';
        $cache['MONGO_DB']  = $cache['MONGO_DB'] ?? 'sikandang';
        $cache['PORT']      = $cache['PORT'] ?? '8000';
    }

    return $cache;
}