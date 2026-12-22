<?php

use MongoDB\BSON\UTCDateTime;
use MongoDB\Driver\Exception\BulkWriteException;

/**
 * Repository users di MongoDB, fondasi auth SiKandang.
 *
 * Bentuk dokumen:
 *   { _id: 1, username: "admin", password_hash: "$2y$10$...",
 *     nama: "Administrator", role: "admin",
 *     created_at: UTCDateTime, updated_at: UTCDateTime }
 *
 * Password tidak pernah disimpan apa adanya, hanya hash bcrypt dari
 * password_hash(). Layer ini hanya urusan database: session, cookie,
 * dan halaman login adalah bagian backend/frontend.
 */
class UserRepository
{
    private function users()
    {
        return Mongo::collection('users');
    }

    /** Bentuk aman untuk dikembalikan ke layer atas, tanpa password_hash. */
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

    /**
     * Buat user baru. Username dinormalisasi huruf kecil dan unik,
     * ditegakkan indeks username_unik di database.
     *
     * @throws UsernameSudahDipakaiException kalau username sudah ada
     * @throws InvalidArgumentException kalau role tidak dikenal
     */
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

    /** Cari user berdasarkan username, null kalau tidak ada. Tanpa password_hash. */
    public function findByUsername(string $username): ?array
    {
        $dokumen = $this->users()->findOne(
            ['username' => self::normalisasiUsername($username)]
        );

        return $dokumen === null ? null : $this->petakan($dokumen);
    }

    /**
     * Verifikasi kredensial login. Mengembalikan data user (tanpa
     * password_hash) kalau username ada dan password cocok, null kalau
     * salah satu gagal. Backend cukup membalas 401 untuk null, tanpa
     * membedakan username tidak ada atau password salah.
     */
    public function verifyPassword(string $username, string $password): ?array
    {
        $dokumen = $this->users()->findOne(
            ['username' => self::normalisasiUsername($username)]
        );

        if ($dokumen === null) {
            // Tetap jalankan password_verify terhadap hash dummy supaya
            // waktu respons tidak membocorkan username ada atau tidak.
            password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
            return null;
        }

        if (!password_verify($password, (string) $dokumen['password_hash'])) {
            return null;
        }

        // Hash lama dengan cost di bawah standar sekarang dinaikkan diam-diam.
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

    /**
     * Ganti password setelah password lama terbukti benar.
     * Mengembalikan false kalau user tidak ada atau password lama salah.
     */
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

/** Username bentrok dengan indeks unik users.username. */
class UsernameSudahDipakaiException extends RuntimeException
{
}
