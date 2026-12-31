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
            ->maxLength('username', 'Username', 50)
            ->required('password', 'Password')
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
