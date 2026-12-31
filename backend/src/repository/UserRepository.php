<?php

use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;
use MongoDB\Driver\Exception\BulkWriteException;

class UserRepository
{
    private function users(): Collection
    {
        return Mongo::collection('users');
    }

    private function petakan(array $dokumen): array
    {
        return [
            'id_user' => (int) $dokumen['_id'],
            'username' => (string) $dokumen['username'],
            'nama' => (string) $dokumen['nama'],
            'role' => (string) $dokumen['role'],
        ];
    }

    public static function normalisasiUsername(string $username): string
    {
        return strtolower(trim($username));
    }

    public function create(string $username, string $password, string $nama, string $role = 'petugas'): array
    {
        if (!in_array($role, ['admin', 'petugas'], true)) {
            throw new InvalidArgumentException("Role tidak dikenal: $role");
        }

        $sekarang = new UTCDateTime();
        $id = Mongo::nextId('users');

        try {
            $this->users()->insertOne([
                '_id' => $id,
                'username' => self::normalisasiUsername($username),
                'password_hash' => password_hash($password, PASSWORD_BCRYPT),
                'nama' => trim($nama),
                'role' => $role,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        } catch (BulkWriteException $e) {
            if ($e->getCode() === 11000) {
                throw new UsernameSudahDipakaiException(
                    'Username sudah dipakai: ' . self::normalisasiUsername($username)
                );
            }
            throw $e;
        }

        return $this->findByUsername($username);
    }

    public function findByUsername(string $username): ?array
    {
        $dokumen = $this->users()->findOne(
            ['username' => self::normalisasiUsername($username)]
        );

        return $dokumen === null ? null : $this->petakan($dokumen);
    }

    public function verifyPassword(string $username, string $password): ?array
    {
        $dokumen = $this->users()->findOne(
            ['username' => self::normalisasiUsername($username)]
        );

        if ($dokumen === null) {
            // Verifikasi ke hash dummy supaya waktu respons tidak membocorkan username ada atau tidak.
            password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
            return null;
        }

        if (!password_verify($password, (string) $dokumen['password_hash'])) {
            return null;
        }

        if (password_needs_rehash((string) $dokumen['password_hash'], PASSWORD_BCRYPT)) {
            $this->users()->updateOne(
                ['_id' => $dokumen['_id']],
                ['$set' => [
                    'password_hash' => password_hash($password, PASSWORD_BCRYPT),
                    'updated_at' => new UTCDateTime(),
                ]]
            );
        }

        return $this->petakan($dokumen);
    }

    public function changePassword(string $username, string $passwordLama, string $passwordBaru): bool
    {
        if ($this->verifyPassword($username, $passwordLama) === null) {
            return false;
        }

        $hasil = $this->users()->updateOne(
            ['username' => self::normalisasiUsername($username)],
            ['$set' => [
                'password_hash' => password_hash($passwordBaru, PASSWORD_BCRYPT),
                'updated_at' => new UTCDateTime(),
            ]]
        );

        return $hasil->getModifiedCount() > 0;
    }

    public function findByGoogleSub(string $sub): ?array
    {
        $dokumen = $this->users()->findOne(['google_sub' => $sub]);

        return $dokumen === null ? null : $this->petakan($dokumen);
    }

    public function findByEmail(string $email): ?array
    {
        $dokumen = $this->users()->findOne(
            ['email' => strtolower(trim($email))]
        );

        return $dokumen === null ? null : $this->petakan($dokumen);
    }

    /** Hubungkan akun lokal yang sudah ada dengan akun Google-nya. */
    public function linkGoogle(int $idUser, string $sub, string $email): void
    {
        $this->users()->updateOne(
            ['_id' => $idUser],
            ['$set' => [
                'google_sub' => $sub,
                'email' => strtolower(trim($email)),
                'updated_at' => new UTCDateTime(),
            ]]
        );
    }

    /**
     * Buat akun baru dari profil Google. Password lokal diisi acak dan
     * ter-hash supaya akun tetap bisa memakai login lokal setelah reset,
     * tetapi tidak ada password yang diketahui siapa pun.
     */
    public function createGoogle(string $sub, string $email, string $nama): array
    {
        $email = strtolower(trim($email));
        $dasar = preg_replace('/[^a-z0-9_.-]/', '', explode('@', $email)[0]);
        $dasar = substr($dasar !== '' ? $dasar : 'peternak', 0, 40);

        if (strlen($dasar) < 3) {
            $dasar = str_pad($dasar, 3, '0');
        }

        $username = $dasar;
        $percobaan = 0;

        while ($this->findByUsername($username) !== null) {
            $percobaan++;
            $username = $dasar . $percobaan;
        }

        $sekarang = new UTCDateTime();
        $id = Mongo::nextId('users');

        $this->users()->insertOne([
            '_id' => $id,
            'username' => $username,
            'password_hash' => password_hash(
                bin2hex(random_bytes(32)),
                PASSWORD_BCRYPT
            ),
            'nama' => trim($nama) !== '' ? trim($nama) : $username,
            'role' => 'petugas',
            'email' => $email,
            'google_sub' => $sub,
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ]);

        return $this->findByGoogleSub($sub);
    }

    public function count(): int
    {
        return $this->users()->countDocuments();
    }
}
