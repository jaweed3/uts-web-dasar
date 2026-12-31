<?php

class AuthController
{
    private UserRepository $users;

    public function __construct()
    {
        $this->users = new UserRepository();
    }

    private function bacaBody(): array
    {
        $raw = file_get_contents('php://input');
        $body = [];

        if ($raw !== false && trim($raw) !== '') {
            $json = json_decode($raw, true);

            if (is_array($json)) {
                $body = $json;
            }
        }

        return $body;
    }

    public function login(): void
    {
        $body = $this->bacaBody();

        $validator = Validator::make($body)
            ->required('username', 'Username')
            ->minLength('username', 'Username', 3)
            ->maxLength('username', 'Username', 50)
            ->regex(
                'username',
                'Username',
                '/^[a-z0-9_.-]+$/i',
                'Username hanya boleh huruf, angka, titik, garis bawah, atau tanda hubung'
            )
            ->required('password', 'Password')
            ->minLength('password', 'Password', 8)
            ->maxLength('password', 'Password', 200);

        if ($validator->fails()) {
            Response::error('Validasi gagal', 400, $validator->errors());
            return;
        }

        $user = $this->users->verifyPassword(
            trim((string) $body['username']),
            (string) $body['password']
        );

        if ($user === null) {
            // Pesan sama untuk username tidak ada maupun password salah.
            Response::error('Username atau password salah', 401);
            return;
        }

        Auth::login($user);

        Response::success($user, 'Login berhasil');
    }

    public function register(): void
    {
        $body = $this->bacaBody();

        $validator = Validator::make($body)
            ->required('nama', 'Nama')
            ->maxLength('nama', 'Nama', 100)
            ->required('username', 'Username')
            ->minLength('username', 'Username', 3)
            ->maxLength('username', 'Username', 50)
            ->regex(
                'username',
                'Username',
                '/^[a-z0-9_.-]+$/i',
                'Username hanya boleh huruf, angka, titik, garis bawah, atau tanda hubung'
            )
            ->required('password', 'Password')
            ->minLength('password', 'Password', 8)
            ->maxLength('password', 'Password', 200)
            ->required('konfirmasi_password', 'Konfirmasi password');

        if ($validator->fails()) {
            Response::error('Validasi gagal', 400, $validator->errors());
            return;
        }

        if ((string) $body['password'] !== (string) $body['konfirmasi_password']) {
            Response::error('Validasi gagal', 400, [
                'konfirmasi_password' => 'Konfirmasi password tidak cocok',
            ]);
            return;
        }

        try {
            // Pendaftaran publik selalu membuat petugas, bukan admin.
            $user = $this->users->create(
                (string) $body['username'],
                (string) $body['password'],
                (string) $body['nama'],
                'petugas'
            );
        } catch (UsernameSudahDipakaiException $e) {
            Response::error('Validasi gagal', 422, [
                'username' => 'Username sudah dipakai',
            ]);
            return;
        }

        Auth::login($user);

        Response::success($user, 'Pendaftaran berhasil', 201);
    }

    public function logout(): void
    {
        Auth::logout();

        Response::success(null, 'Logout berhasil');
    }

    public function me(): void
    {
        $user = Auth::user();

        if ($user === null) {
            Response::error('Belum login', 401);
            return;
        }

        Response::success($user);
    }
}
