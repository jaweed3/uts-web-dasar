<?php

/**
 * Validator $jsonSchema per koleksi, pengganti NOT NULL dan CHECK di SQL.
 *
 * Dipisah dari setup.php supaya skema bisa dibaca utuh tanpa kode
 * pembuat koleksi. Validasi di aplikasi (controller) tetap jalan duluan;
 * validator ini pagar terakhir di sisi database.
 */

return [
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
