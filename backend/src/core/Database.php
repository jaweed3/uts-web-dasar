<?php

/**
 * LEGACY. Koneksi PDO/MariaDB lama, sudah tidak dipakai sejak migrasi
 * ke MongoDB (lihat core/Mongo.php). File ini dipertahankan sebagai
 * penanda dan bahan perbandingan laporan, bukan jalur aktif aplikasi.
 * Bootstrap tidak lagi memuat file ini.
 */
class Database
{
    public static function conn(): never
    {
        throw new LogicException(
            'Database PDO/MariaDB sudah legacy. Gunakan class Mongo.'
        );
    }
}
