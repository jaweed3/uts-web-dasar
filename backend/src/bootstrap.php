<?php

// Peringatan PHP tidak boleh tercetak ke respons: satu baris warning
// merusak JSON, header redirect, dan regenerasi sesi, selain membocorkan
// path server. Error tetap dicatat ke log.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

header('Content-Type: application/json; charset=utf-8');

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if ($origin !== '') {
    // Origin pemanggil dipantulkan supaya cookie sesi ikut terkirim;
    // Access-Control-Allow-Origin: * tidak boleh dipakai bersama credentials.
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Credentials: true');
} else {
    header('Access-Control-Allow-Origin: *');
}

header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: no-store');

require_once __DIR__ . '/load.php';

Auth::start();
