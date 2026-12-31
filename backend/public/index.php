<?php
require_once __DIR__ . '/../src/bootstrap.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');


if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';

$prefix = '/sikandang/api';
if (str_starts_with($path, $prefix)) {
    $path = substr($path, strlen($prefix));
}
$path = '/' . trim($path, '/');

$authController    = new AuthController();
$googleController  = new GoogleAuthController();
$pakanController   = new PakanController();
$catatanController = new CatatanHarianController();
$riwayatController = new RiwayatStokController();
$cuacaController   = new CuacaController();

try {
    // Rute publik: health check, auth (login/daftar/logout), dan cek sesi.
    if ($method === 'GET' && $path === '/health') {
        try {
            $sehat = Mongo::ping();
        } catch (Throwable $e) {
            error_log('[HEALTH] ' . $e->getMessage());
            $sehat = false;
        }

        if (!$sehat) {
            Response::error('Database tidak dapat dijangkau', 503);
            return;
        }

        Response::success(['status' => 'ok', 'database' => 'ok']);
    } elseif ($method === 'POST' && $path === '/login') {
        $authController->login();
    } elseif ($method === 'POST' && $path === '/register') {
        $authController->register();
    } elseif ($method === 'POST' && $path === '/logout') {
        $authController->logout();
    } elseif ($method === 'GET' && $path === '/me') {
        $authController->me();
    } elseif ($method === 'GET' && $path === '/auth/google') {
        $googleController->mulai();
    } elseif ($method === 'GET' && $path === '/auth/google/callback') {
        $googleController->callback();
    } elseif ($method === 'GET' && $path === '/auth/google/status') {
        $googleController->status();
    } elseif (in_array($path, ['/health', '/login', '/register', '/logout', '/me', '/auth/google', '/auth/google/callback', '/auth/google/status'], true)) {
        Response::error('Endpoint tidak ditemukan', 404);
    } elseif (!Auth::check()) {
        Response::error('Silakan login terlebih dahulu', 401);
    } elseif ($method === 'GET' && $path === '/pakan') {
        $pakanController->index();
    } elseif ($method === 'POST' && $path === '/pakan') {
        $pakanController->store();
    } elseif ($method === 'GET' && preg_match('#^/pakan/(\d+)$#', $path, $m)) {
        $pakanController->show((int) $m[1]);
    } elseif ($method === 'PUT' && preg_match('#^/pakan/(\d+)$#', $path, $m)) {
        $pakanController->update((int) $m[1]);
    } elseif ($method === 'DELETE' && preg_match('#^/pakan/(\d+)$#', $path, $m)) {
        $pakanController->destroy((int) $m[1]);
    } elseif ($method === 'GET' && $path === '/catatan-harian') {
        $catatanController->index();
    } elseif ($method === 'POST' && $path === '/catatan-harian') {
        $catatanController->store();
    } elseif ($method === 'PUT' && preg_match('#^/catatan-harian/(\d+)$#', $path, $m)) {
        $catatanController->update((int) $m[1]);
    } elseif ($method === 'DELETE' && preg_match('#^/catatan-harian/(\d+)$#', $path, $m)) {
        $catatanController->destroy((int) $m[1]);
    } elseif ($method === 'GET' && $path === '/riwayat-stok') {
        $riwayatController->index();
    } elseif ($method === 'GET' && $path === '/cuaca') {
        $cuacaController->index();
    } else {
        Response::error('Endpoint tidak ditemukan', 404);
    }
} catch (MongoDB\Driver\Exception\Exception $e) {
    error_log('[MONGO] ' . $e->getMessage());

    Response::error('Terjadi kesalahan pada database', 500);
} catch (Throwable $e) {
    error_log('[SERVER] ' . $e->getMessage());

    Response::error('Terjadi kesalahan pada server', 500);
}
