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

    // Indeks lama nama_pakan unik global diganti unik per pemilik:
    // dua user boleh punya pakan bernama sama.
    foreach (['nama_pakan_unik', 'user_nama_pakan_unik'] as $indeksLama) {
        try {
            $pakan->dropIndex($indeksLama);
        } catch (Throwable $e) {
            // belum ada, abaikan
        }
    }

    $pakan->createIndex(
        ['user_id' => 1, 'nama_pakan' => 1],
        [
            'unique' => true,
            'name' => 'user_nama_pakan_unik',
            // MongoDB tidak mengizinkan $exists:false di partial index;
            // deleted_at:null mencocokkan dokumen aktif (field absen/null)
            // dan mengecualikan dokumen yang sudah soft-delete (BSON date).
            'partialFilterExpression' => ['deleted_at' => null],
        ]
    );
    Mongo::collection('catatan_harian')->createIndex(['user_id' => 1, 'id_pakan' => 1]);
    Mongo::collection('catatan_harian')->createIndex(['user_id' => 1, 'tanggal' => -1]);
    Mongo::collection('log_stok_pakan')->createIndex(['user_id' => 1, '_id' => -1]);
    Mongo::collection('log_stok_pakan')->createIndex(['id_pakan' => 1, '_id' => -1]);
    Mongo::collection('users')->createIndex(
        ['username' => 1],
        ['unique' => true, 'name' => 'username_unik']
    );
    // Unik hanya untuk akun yang terhubung Google (field ada).
    Mongo::collection('users')->createIndex(
        ['google_sub' => 1],
        [
            'unique' => true,
            'name' => 'google_sub_unik',
            'partialFilterExpression' => ['google_sub' => ['$exists' => true]],
        ]
    );
    Mongo::collection('users')->createIndex(
        ['email' => 1],
        [
            'unique' => true,
            'name' => 'email_unik',
            'partialFilterExpression' => ['email' => ['$exists' => true]],
        ]
    );

    echo "Indeks siap.\n";
}

function seedPakan(array $seed, int $adminId): void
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
        $dokumen['user_id'] = $adminId;
        $dokumen['created_at'] = $sekarang;
        $dokumen['updated_at'] = $sekarang;
        $pakan->insertOne($dokumen);

        $log->catat(
            $adminId,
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

/** Mengembalikan id admin pemilik data demo. */
function seedAdmin(array $admin): int
{
    $users = new UserRepository();

    if ($users->count() > 0) {
        echo "Seed admin dilewati, koleksi users sudah berisi data.\n";
        $adminAda = Mongo::collection('users')->findOne(
            ['role' => 'admin'],
            ['sort' => ['_id' => 1]]
        );

        if ($adminAda === null) {
            fwrite(STDERR, "Koleksi users berisi data tetapi tidak ada user admin.\n");
            exit(1);
        }

        return (int) $adminAda['_id'];
    }

    $cfg = config();
    $password = getenv('SIKANDANG_ADMIN_PASSWORD') ?: ($cfg['SIKANDANG_ADMIN_PASSWORD'] ?? '');

    if ($password === '') {
        fwrite(STDERR, "SIKANDANG_ADMIN_PASSWORD wajib diisi untuk seed admin pertama kali.\n");
        exit(1);
    }

    $dibuat = $users->create($admin['username'], $password, $admin['nama'], $admin['role']);

    echo "Seed admin masuk: username {$admin['username']}.\n";

    return (int) $dibuat['id_user'];
}

/**
 * Dokumen lama tanpa user_id di-assign ke admin (idempotent).
 * Sama dengan db/mongodb/migrate-user-id.php, dijalankan di sini supaya
 * deploy otomatis memigrasi data lama sebelum aplikasi melayani request.
 */
function migrasiUserId(int $adminId): void
{
    foreach (['pakan', 'catatan_harian', 'log_stok_pakan'] as $koleksi) {
        $hasil = Mongo::collection($koleksi)->updateMany(
            ['user_id' => ['$exists' => false]],
            ['$set' => ['user_id' => $adminId]]
        );

        if ($hasil->getModifiedCount() > 0) {
            echo "Migrasi user_id $koleksi: {$hasil->getModifiedCount()} dokumen ke admin.\n";
        }
    }
}

$db = Mongo::db();
$cfg = config();
$seed = require __DIR__ . '/seed.php';

echo "Database: {$cfg['MONGO_DB']}\n";

pasangValidator($db, require __DIR__ . '/schema.php');
$adminId = seedAdmin($seed['admin']);
migrasiUserId($adminId);
pasangIndeks();
seedPakan($seed['pakan'], $adminId);

echo 'Selesai. Ping MongoDB: ' . (Mongo::ping() ? 'OK' : 'GAGAL') . "\n";
