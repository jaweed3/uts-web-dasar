<?php

/**
 * Setup database MongoDB SiKandang: koleksi, validator, indeks, dan seed.
 *
 * Pengganti urutan import 01_schema.sql, 02_seed.sql, 03_triggers.sql,
 * 04_sp.sql di versi MariaDB. Script ini idempotent: aman dijalankan
 * berulang, seed hanya masuk kalau koleksi tujuannya masih kosong.
 *
 * Definisi validator ada di schema.php dan data seed di seed.php; file ini
 * cuma urusan menjalankan keduanya. Jalankan dari folder backend setelah
 * composer install:
 *   php db/mongodb/setup.php
 */

use MongoDB\BSON\UTCDateTime;
use MongoDB\Database as MongoDatabase;

require_once __DIR__ . '/cli.php';

/** Pasang validator $jsonSchema, sekaligus buat koleksi yang belum ada. */
function pasangValidator(MongoDatabase $db, array $validators): void
{
    $ada = iterator_to_array($db->listCollectionNames(), false);

    foreach ($validators as $nama => $schema) {
        $validator = ['$jsonSchema' => $schema];

        if (in_array($nama, $ada, true)) {
            $db->command([
                'collMod' => $nama,
                'validator' => $validator,
                'validationLevel' => 'moderate',
            ]);
            echo "Validator diperbarui: $nama\n";
            continue;
        }

        $db->createCollection($nama, [
            'validator' => $validator,
            'validationLevel' => 'moderate',
        ]);
        echo "Koleksi dibuat: $nama\n";
    }
}

/** Indeks yang menopang query utama. createIndex idempotent, aman diulang. */
function pasangIndeks(): void
{
    Mongo::collection('pakan')->createIndex(
        ['nama_pakan' => 1],
        ['unique' => true, 'name' => 'nama_pakan_unik']
    );
    Mongo::collection('catatan_harian')->createIndex(['id_pakan' => 1]);
    Mongo::collection('catatan_harian')->createIndex(['tanggal' => -1]);
    Mongo::collection('log_stok_pakan')->createIndex(['id_pakan' => 1, '_id' => -1]);
    Mongo::collection('users')->createIndex(
        ['username' => 1],
        ['unique' => true, 'name' => 'username_unik']
    );

    echo "Indeks siap.\n";
}

/** Seed pakan beserta log stok awal, sama dengan 02_seed.sql lama. */
function seedPakan(array $seed): void
{
    $pakan = Mongo::collection('pakan');

    if ($pakan->countDocuments() > 0) {
        echo "Seed pakan dilewati, koleksi pakan sudah berisi data.\n";
        return;
    }

    $sekarang = new UTCDateTime();
    $log = new LogStokRepository();
    $idTerakhir = 0;

    foreach ($seed as $dokumen) {
        $dokumen['created_at'] = $sekarang;
        $dokumen['updated_at'] = $sekarang;
        $pakan->insertOne($dokumen);

        $log->catat(
            $dokumen['_id'],
            0.0,
            (float) $dokumen['stok_kg'],
            "Stok awal {$dokumen['nama_pakan']}"
        );
        $idTerakhir = max($idTerakhir, (int) $dokumen['_id']);
    }

    Mongo::syncCounter('pakan', $idTerakhir);
    echo 'Seed pakan masuk: ' . count($seed) . " jenis pakan.\n";
}

/** Seed admin demo, hanya kalau koleksi users masih kosong. */
function seedAdmin(array $admin): void
{
    $users = new UserRepository();

    if ($users->count() > 0) {
        echo "Seed admin dilewati, koleksi users sudah berisi data.\n";
        return;
    }

    // Password awal wajib diganti setelah login pertama, apalagi kalau
    // situsnya bisa diakses publik.
    $password = getenv('SIKANDANG_ADMIN_PASSWORD') ?: $admin['password_default'];
    $users->create($admin['username'], $password, $admin['nama'], $admin['role']);

    echo "Seed admin masuk: username {$admin['username']} (password awal wajib diganti).\n";
}

// --- Jalankan ---

$db = Mongo::db();
$cfg = config();
$seed = require __DIR__ . '/seed.php';

echo "Database: {$cfg['MONGO_DB']}\n";

pasangValidator($db, require __DIR__ . '/schema.php');
pasangIndeks();
seedPakan($seed['pakan']);
seedAdmin($seed['admin']);

echo 'Selesai. Ping MongoDB: ' . (Mongo::ping() ? 'OK' : 'GAGAL') . "\n";
