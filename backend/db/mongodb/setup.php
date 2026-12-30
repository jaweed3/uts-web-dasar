<?php

use MongoDB\BSON\UTCDateTime;
use MongoDB\Database as MongoDatabase;

require_once __DIR__ . '/cli.php';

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

function pasangIndeks(): void
{
    $pakan = Mongo::collection('pakan');

    try {
        $pakan->dropIndex('nama_pakan_unik');
    } catch (Throwable $e) {
        // belum ada, abaikan
    }

    $pakan->createIndex(
        ['nama_pakan' => 1],
        [
            'unique' => true,
            'name' => 'nama_pakan_unik',
            // MongoDB tidak mengizinkan $exists:false di partial index;
            // deleted_at:null mencocokkan dokumen aktif (field absen/null)
            // dan mengecualikan dokumen yang sudah soft-delete (BSON date).
            'partialFilterExpression' => ['deleted_at' => null],
        ]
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

function seedAdmin(array $admin): void
{
    $users = new UserRepository();

    if ($users->count() > 0) {
        echo "Seed admin dilewati, koleksi users sudah berisi data.\n";
        return;
    }

    $cfg = config();
    $password = getenv('SIKANDANG_ADMIN_PASSWORD') ?: ($cfg['SIKANDANG_ADMIN_PASSWORD'] ?? '');

    if ($password === '') {
        fwrite(STDERR, "SIKANDANG_ADMIN_PASSWORD wajib diisi untuk seed admin pertama kali.\n");
        exit(1);
    }

    $users->create($admin['username'], $password, $admin['nama'], $admin['role']);

    echo "Seed admin masuk: username {$admin['username']}.\n";
}

$db = Mongo::db();
$cfg = config();
$seed = require __DIR__ . '/seed.php';

echo "Database: {$cfg['MONGO_DB']}\n";

pasangValidator($db, require __DIR__ . '/schema.php');
pasangIndeks();
seedPakan($seed['pakan']);
seedAdmin($seed['admin']);

echo 'Selesai. Ping MongoDB: ' . (Mongo::ping() ? 'OK' : 'GAGAL') . "\n";
