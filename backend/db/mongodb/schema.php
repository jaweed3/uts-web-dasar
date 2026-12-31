<?php

return [
    'pakan' => [
        'bsonType' => 'object',
        'required' => ['user_id', 'nama_pakan', 'stok_kg'],
        'properties' => [
            'user_id' => ['bsonType' => ['int', 'long']],
            'nama_pakan' => ['bsonType' => 'string', 'minLength' => 1, 'maxLength' => 100],
            'stok_kg' => ['bsonType' => ['double', 'int', 'long'], 'minimum' => 0],
            'deleted_at' => ['bsonType' => 'date'],
        ],
    ],
    'catatan_harian' => [
        'bsonType' => 'object',
        'required' => ['user_id', 'kandang', 'id_pakan', 'jumlah_pakan_kg', 'tanggal', 'panen'],
        'properties' => [
            'user_id' => ['bsonType' => ['int', 'long']],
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
            'deleted_at' => ['bsonType' => 'date'],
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
            // Opsional: hanya terisi untuk akun yang terhubung Google.
            'email' => ['bsonType' => 'string', 'maxLength' => 254],
            'google_sub' => ['bsonType' => 'string', 'maxLength' => 255],
        ],
    ],
    'log_stok_pakan' => [
        'bsonType' => 'object',
        'required' => ['user_id', 'id_pakan', 'stok_sebelum', 'stok_sesudah', 'keterangan', 'tanggal'],
        'properties' => [
            'user_id' => ['bsonType' => ['int', 'long']],
            'id_pakan' => ['bsonType' => ['int', 'long']],
            'stok_sebelum' => ['bsonType' => ['double', 'int', 'long'], 'minimum' => 0],
            'stok_sesudah' => ['bsonType' => ['double', 'int', 'long'], 'minimum' => 0],
            'keterangan' => ['bsonType' => 'string', 'maxLength' => 255],
            'tanggal' => ['bsonType' => 'date'],
        ],
    ],
];
