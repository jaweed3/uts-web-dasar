<?php
// Debug koneksi MongoDB: ping + daftar pakan. Jalankan dari CLI atau browser lokal.
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/config/config.php';
require_once __DIR__ . '/src/core/Mongo.php';
require_once __DIR__ . '/src/repository/PakanRepository.php';

try {
    echo 'Ping MongoDB: ' . (Mongo::ping() ? 'OK' : 'GAGAL') . PHP_EOL;
    $hasil = (new PakanRepository())->all();
    echo json_encode($hasil, JSON_PRETTY_PRINT) . PHP_EOL;
} catch (Throwable $e) {
    echo 'GAGAL: ' . $e->getMessage() . PHP_EOL;
}
