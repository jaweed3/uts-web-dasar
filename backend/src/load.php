<?php

/**
 * Satu-satunya daftar pemuatan kode aplikasi.
 *
 * Dipakai jalur HTTP (src/bootstrap.php) dan script CLI di db/mongodb.
 * Class aplikasi ada di global namespace tanpa autoload Composer, jadi
 * require-nya dikumpulkan di sini supaya tidak tersebar di tiap script.
 */

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}

require_once __DIR__ . '/config/config.php';

require_once __DIR__ . '/core/exception/StokTidakCukupException.php';
require_once __DIR__ . '/core/exception/UsernameSudahDipakaiException.php';

require_once __DIR__ . '/core/PakanLookup.php';
require_once __DIR__ . '/core/Response.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Mongo.php';
require_once __DIR__ . '/core/Validator.php';

require_once __DIR__ . '/repository/LogStokRepository.php';
require_once __DIR__ . '/repository/PakanRepository.php';
require_once __DIR__ . '/repository/CatatanHarianRepository.php';
require_once __DIR__ . '/repository/RiwayatStokRepository.php';
require_once __DIR__ . '/repository/UserRepository.php';

require_once __DIR__ . '/controller/AuthController.php';
require_once __DIR__ . '/controller/GoogleAuthController.php';
require_once __DIR__ . '/controller/PakanController.php';
require_once __DIR__ . '/controller/CatatanHarianController.php';
require_once __DIR__ . '/controller/RiwayatStokController.php';
require_once __DIR__ . '/controller/CuacaController.php';
