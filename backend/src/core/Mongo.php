<?php

use MongoDB\Client;
use MongoDB\Collection;
use MongoDB\Database as MongoDatabase;
use MongoDB\Operation\FindOneAndUpdate;

/**
 * Koneksi MongoDB SiKandang.
 *
 * Pengganti core/Database.php (PDO/MariaDB). Semua repository mengambil
 * koleksi dari sini supaya URI dan nama database cukup diatur di .env.
 */
class Mongo
{
    private static ?Client $client = null;

    public static function client(): Client
    {
        if (self::$client === null) {
            if (!extension_loaded('mongodb')) {
                throw new RuntimeException(
                    'Ekstensi PHP mongodb belum terpasang. Jalankan: pecl install mongodb'
                );
            }

            $cfg = config();

            self::$client = new Client($cfg['MONGO_URI'], [], [
                // Dokumen dikembalikan sebagai array PHP biasa, bukan BSONDocument,
                // supaya bentuknya mirip hasil fetch PDO dulu.
                'typeMap' => [
                    'root' => 'array',
                    'document' => 'array',
                    'array' => 'array',
                ],
            ]);
        }

        return self::$client;
    }

    public static function db(): MongoDatabase
    {
        $cfg = config();

        return self::client()->selectDatabase($cfg['MONGO_DB']);
    }

    public static function collection(string $nama): Collection
    {
        return self::db()->selectCollection($nama);
    }

    /**
     * Nomor urut berikutnya untuk sebuah koleksi, pengganti AUTO_INCREMENT.
     *
     * findOneAndUpdate + $inc itu atomik di MongoDB, jadi request yang
     * bersamaan tidak akan menerima nomor yang sama.
     */
    public static function nextId(string $koleksi): int
    {
        $counter = self::collection('counters')->findOneAndUpdate(
            ['_id' => $koleksi],
            ['$inc' => ['seq' => 1]],
            [
                'upsert' => true,
                'returnDocument' => FindOneAndUpdate::RETURN_DOCUMENT_AFTER,
            ]
        );

        return (int) $counter['seq'];
    }

    /**
     * Pastikan counter tidak tertinggal di belakang data yang sudah ada.
     * Dipakai seed supaya ID hasil seed tidak bentrok dengan ID berikutnya.
     */
    public static function syncCounter(string $koleksi, int $terakhir): void
    {
        self::collection('counters')->updateOne(
            ['_id' => $koleksi],
            ['$max' => ['seq' => $terakhir]],
            ['upsert' => true]
        );
    }

    public static function ping(): bool
    {
        $hasil = self::db()->command(['ping' => 1])->toArray();

        return isset($hasil[0]['ok']) && (float) $hasil[0]['ok'] === 1.0;
    }
}

/** Stok pakan tidak mencukupi untuk pemberian yang diminta. */
class StokTidakCukupException extends RuntimeException
{
}
