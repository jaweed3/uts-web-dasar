<?php

/**
 * Setup database MongoDB SiKandang: koleksi, validator, indeks, dan seed.
 *
 * Pengganti urutan import 01_schema.sql, 02_seed.sql, 03_triggers.sql,
 * 04_sp.sql di versi MariaDB. Script ini idempotent: aman dijalankan
 * berulang, seed hanya masuk kalau koleksi pakan masih kosong.
 *
 * Jalankan dari folder backend setelah composer install:
 *   php db/mongodb/setup.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Script ini hanya untuk CLI.\n");
}

$autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "vendor/autoload.php tidak ditemukan. Jalankan composer install di folder backend.\n");
    exit(1);
}
require_once $autoload;
require_once dirname(__DIR__, 2) . '/src/config/config.php';
require_once dirname(__DIR__, 2) . '/src/core/Mongo.php';
require_once dirname(__DIR__, 2) . '/src/repository/UserRepository.php';

use MongoDB\BSON\UTCDateTime;

$db = Mongo::db();
$cfg = config();

echo "Database: {$cfg['MONGO_DB']}\n";

// --- Koleksi + validator ($jsonSchema), pengganti NOT NULL dan CHECK ---

$validators = [
    'pakan' => [
        'bsonType' => 'object',
        'required' => ['nama_pakan', 'stok_kg'],
        'properties' => [
            'nama_pakan' => ['bsonType' => 'string', 'minLength' => 1, 'maxLength' => 100],
            'stok_kg' => ['bsonType' => ['double', 'int', 'long'], 'minimum' => 0],
        ],
    ],
    'catatan_harian' => [
        'bsonType' => 'object',
        'required' => ['kandang', 'id_pakan', 'jumlah_pakan_kg', 'tanggal', 'panen'],
        'properties' => [
            'kandang' => ['bsonType' => 'string', 'minLength' => 1, 'maxLength' => 50],
            'id_pakan' => ['bsonType' => ['int', 'long']],
            'jumlah_pakan_kg' => ['bsonType' => ['double', 'int', 'long'], 'minimum' => 0, 'exclusiveMinimum' => true],
            'tanggal' => ['bsonType' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$'],
            'panen' => [
                'bsonType' => 'object',
                'required' => ['jumlah_telur', 'berat_telur_kg'],
                'properties' => [
                    'jumlah_telur' => ['bsonType' => ['int', 'long'], 'minimum' => 0],
                    'berat_telur_kg' => ['bsonType' => ['double', 'int', 'long'], 'minimum' => 0],
                ],
            ],
        ],
    ],
    'users' => [
        'bsonType' => 'object',
        'required' => ['username', 'password_hash', 'nama', 'role'],
        'properties' => [
            'username' => ['bsonType' => 'string', 'minLength' => 3, 'maxLength' => 50, 'pattern' => '^[a-z0-9_.-]+$'],
            'password_hash' => ['bsonType' => 'string', 'minLength' => 20],
            'nama' => ['bsonType' => 'string', 'minLength' => 1, 'maxLength' => 100],
            'role' => ['enum' => ['admin', 'petugas']],
        ],
    ],
    'log_stok_pakan' => [
        'bsonType' => 'object',
        'required' => ['id_pakan', 'stok_sebelum', 'stok_sesudah', 'keterangan', 'tanggal'],
        'properties' => [
            'id_pakan' => ['bsonType' => ['int', 'long']],
            'stok_sebelum' => ['bsonType' => ['double', 'int', 'long'], 'minimum' => 0],
            'stok_sesudah' => ['bsonType' => ['double', 'int', 'long'], 'minimum' => 0],
            'keterangan' => ['bsonType' => 'string', 'maxLength' => 255],
            'tanggal' => ['bsonType' => 'date'],
        ],
    ],
];

$ada = [];
foreach ($db->listCollections() as $koleksi) {
    $ada[] = $koleksi->getName();
}

foreach ($validators as $nama => $schema) {
    $validator = ['$jsonSchema' => $schema];

    if (in_array($nama, $ada, true)) {
        $db->command([
            'collMod' => $nama,
            'validator' => $validator,
            'validationLevel' => 'moderate',
        ]);
        echo "Validator diperbarui: $nama\n";
    } else {
        $db->createCollection($nama, [
            'validator' => $validator,
            'validationLevel' => 'moderate',
        ]);
        echo "Koleksi dibuat: $nama\n";
    }
}

// --- Indeks ---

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

// --- Seed, sama dengan 02_seed.sql lama ---

$pakan = Mongo::collection('pakan');

if ($pakan->countDocuments() === 0) {
    $seed = [
        ['_id' => 1, 'nama_pakan' => 'Konsentrat', 'stok_kg' => 100.0],
        ['_id' => 2, 'nama_pakan' => 'Bekatul', 'stok_kg' => 40.0],
        ['_id' => 3, 'nama_pakan' => 'Jagung Giling', 'stok_kg' => 75.0],
    ];

    $sekarang = new UTCDateTime();

    foreach ($seed as $dokumen) {
        $dokumen['created_at'] = $sekarang;
        $dokumen['updated_at'] = $sekarang;
        $pakan->insertOne($dokumen);

        Mongo::collection('log_stok_pakan')->insertOne([
            '_id' => Mongo::nextId('log_stok_pakan'),
            'id_pakan' => $dokumen['_id'],
            'stok_sebelum' => 0.0,
            'stok_sesudah' => $dokumen['stok_kg'],
            'keterangan' => "Stok awal {$dokumen['nama_pakan']}",
            'tanggal' => $sekarang,
        ]);
    }

    Mongo::syncCounter('pakan', 3);
    echo "Seed pakan masuk: 3 jenis pakan.\n";
} else {
    echo "Seed dilewati, koleksi pakan sudah berisi data.\n";
}

// --- Seed admin demo, hanya kalau koleksi users masih kosong ---
// Password awal bisa dioverride lewat env SIKANDANG_ADMIN_PASSWORD
// sebelum setup pertama kali dijalankan. Wajib diganti setelah login
// pertama, apalagi kalau situsnya bisa diakses publik.

$users = new UserRepository();

if ($users->count() === 0) {
    $passwordAdmin = getenv('SIKANDANG_ADMIN_PASSWORD') ?: 'sikandang123';
    $users->create('admin', $passwordAdmin, 'Administrator', 'admin');
    echo "Seed admin masuk: username admin (password awal wajib diganti).\n";
} else {
    echo "Seed admin dilewati, koleksi users sudah berisi data.\n";
}

echo "Selesai. Ping MongoDB: " . (Mongo::ping() ? 'OK' : 'GAGAL') . "\n";
