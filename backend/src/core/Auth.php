<?php

/**
 * Pengelola sesi login berbasis PHP session.
 *
 * Menyimpan data user yang aman ditampilkan (tanpa password_hash) di
 * $_SESSION. Cookie sesi memakai HttpOnly, SameSite=Lax di HTTP lokal,
 * dan SameSite=None + Secure saat diakses lewat HTTPS.
 */
class Auth
{
    private const SESSION_KEY = 'user';

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $savePath = session_save_path();

        if ($savePath === '' || !is_dir($savePath) || !is_writable($savePath)) {
            $fallback = sys_get_temp_dir() . '/sikandang-sessions';

            if (!is_dir($fallback)) {
                @mkdir($fallback, 0700, true);
            }

            if (is_dir($fallback) && is_writable($fallback)) {
                session_save_path($fallback);
            }
        }

        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

        session_name('sikandang_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'secure' => $https,
            // Cookie SameSite=None wajib Secure; di HTTP lokal pakai Lax.
            'samesite' => $https ? 'None' : 'Lax',
        ]);

        session_start();
    }

    public static function login(array $user): void
    {
        self::start();

        session_regenerate_id(true);

        $_SESSION[self::SESSION_KEY] = [
            'id_user' => (int) ($user['id_user'] ?? 0),
            'username' => (string) ($user['username'] ?? ''),
            'nama' => (string) ($user['nama'] ?? ''),
            'role' => (string) ($user['role'] ?? 'petugas'),
        ];
    }

    public static function user(): ?array
    {
        self::start();

        $user = $_SESSION[self::SESSION_KEY] ?? null;

        return is_array($user) ? $user : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    /** ID user yang sedang login, dipakai membatasi semua query data. */
    public static function id(): ?int
    {
        $user = self::user();

        return $user === null ? null : (int) $user['id_user'];
    }

    public static function logout(): void
    {
        self::start();

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'] ?? '',
                'secure' => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
    }
}
