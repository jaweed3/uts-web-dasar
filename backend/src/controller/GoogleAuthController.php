<?php

/**
 * Login dengan Google (OAuth 2.0 authorization code flow, server-side).
 *
 * Opsional: aktif hanya bila GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, dan
 * GOOGLE_REDIRECT_URI terisi di environment. Belum terkonfigurasi berarti
 * endpoint mulai/callback membalas 503 dan tombol Google disembunyikan
 * frontend, sedangkan login lokal tetap jalan penuh.
 *
 * Alur: GET /auth/google mengarahkan ke Google dengan state anti-CSRF di
 * sesi, Google kembali ke GET /auth/google/callback membawa code, server
 * menukar code ke token, mengambil profil dari userinfo, lalu membuat
 * sesi login yang sama seperti login lokal.
 */
class GoogleAuthController
{
    private UserRepository $users;

    public function __construct()
    {
        $this->users = new UserRepository();
    }

    private function konfigurasi(): ?array
    {
        $cfg = config();
        $clientId = trim((string) ($cfg['GOOGLE_CLIENT_ID'] ?? ''));
        $clientSecret = trim((string) ($cfg['GOOGLE_CLIENT_SECRET'] ?? ''));
        $redirectUri = trim((string) ($cfg['GOOGLE_REDIRECT_URI'] ?? ''));

        if ($clientId === '' || $clientSecret === '' || $redirectUri === '') {
            return null;
        }

        return [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
        ];
    }

    /** Dipakai frontend untuk memutuskan tombol Google ditampilkan. */
    public function status(): void
    {
        Response::success(['google_aktif' => $this->konfigurasi() !== null]);
    }

    public function mulai(): void
    {
        $cfg = $this->konfigurasi();

        if ($cfg === null) {
            Response::error('Login Google belum dikonfigurasi', 503);
            return;
        }

        Auth::start();

        $state = bin2hex(random_bytes(32));
        $_SESSION['google_oauth_state'] = $state;
        $_SESSION['google_oauth_state_at'] = time();

        $url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => $cfg['client_id'],
            'redirect_uri' => $cfg['redirect_uri'],
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        header('Location: ' . $url, true, 302);
        exit;
    }

    public function callback(): void
    {
        $cfg = $this->konfigurasi();

        if ($cfg === null) {
            Response::error('Login Google belum dikonfigurasi', 503);
            return;
        }

        Auth::start();

        $stateSesi = (string) ($_SESSION['google_oauth_state'] ?? '');
        $stateDibuat = (int) ($_SESSION['google_oauth_state_at'] ?? 0);
        unset($_SESSION['google_oauth_state'], $_SESSION['google_oauth_state_at']);

        $state = (string) ($_GET['state'] ?? '');
        $code = (string) ($_GET['code'] ?? '');

        // State wajib cocok dan berumur maksimal 10 menit (anti-CSRF).
        if (
            isset($_GET['error'])
            || $stateSesi === ''
            || !hash_equals($stateSesi, $state)
            || time() - $stateDibuat > 600
            || $code === ''
        ) {
            $this->gagal();
            return;
        }

        $token = $this->tukarCode($cfg, $code);
        $profil = $token === null ? null : $this->ambilProfil($token);

        if ($profil === null) {
            $this->gagal();
            return;
        }

        $sub = (string) ($profil['sub'] ?? '');
        $email = strtolower(trim((string) ($profil['email'] ?? '')));
        $emailTerverifikasi = ($profil['email_verified'] ?? false) === true
            || ($profil['email_verified'] ?? '') === 'true';
        $nama = trim((string) ($profil['name'] ?? ''));

        if ($sub === '' || $email === '' || !$emailTerverifikasi) {
            $this->gagal();
            return;
        }

        // Linking: akun yang sudah terhubung google_sub menang, lalu email
        // yang sama dengan akun lokal, terakhir buat akun baru.
        $user = $this->users->findByGoogleSub($sub);

        if ($user === null) {
            $user = $this->users->findByEmail($email);

            if ($user !== null) {
                $this->users->linkGoogle((int) $user['id_user'], $sub, $email);
            }
        }

        if ($user === null) {
            $user = $this->users->createGoogle(
                $sub,
                $email,
                $nama !== '' ? $nama : $email
            );
        }

        Auth::login($user);

        header('Location: /index.html', true, 302);
        exit;
    }

    private function gagal(): void
    {
        header('Location: /login.html?reason=google_gagal', true, 302);
        exit;
    }

    private function tukarCode(array $cfg, string $code): ?string
    {
        $respons = $this->httpPostForm('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'redirect_uri' => $cfg['redirect_uri'],
            'grant_type' => 'authorization_code',
        ]);

        $accessToken = $respons['access_token'] ?? null;

        return is_string($accessToken) && $accessToken !== '' ? $accessToken : null;
    }

    private function ambilProfil(string $accessToken): ?array
    {
        $ch = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken],
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($body === false || $status !== 200) {
            return null;
        }

        $profil = json_decode((string) $body, true);

        return is_array($profil) ? $profil : null;
    }

    private function httpPostForm(string $url, array $data): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($data),
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($body === false || $status !== 200) {
            error_log('[GOOGLE OAUTH] token endpoint membalas ' . $status);
            return [];
        }

        $hasil = json_decode((string) $body, true);

        return is_array($hasil) ? $hasil : [];
    }
}
