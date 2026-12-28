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

    public function count(): int
    {
        return $this->users()->countDocuments();
    }
}
