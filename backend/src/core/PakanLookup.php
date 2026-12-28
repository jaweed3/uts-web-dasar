<?php

/**
 * Tahap aggregation bersama untuk menempelkan nama_pakan ke dokumen yang
 * menyimpan id_pakan (catatan_harian dan log_stok_pakan).
 *
 * Pengganti JOIN ke tabel pakan di versi MariaDB: nama diambil saat baca
 * lewat $lookup, jadi ganti nama pakan langsung tercermin di dokumen lama
 * dan nama tidak perlu diduplikasi ke dokumen catatan.
 */
class PakanLookup
{
    /**
     * @return list<array<string, mixed>> tahap $lookup + $addFields + $project
     */
    public static function stages(): array
    {
        return [
            [
                '$lookup' => [
                    'from' => 'pakan',
                    'localField' => 'id_pakan',
                    'foreignField' => '_id',
                    'as' => 'pakan',
                ],
            ],
            [
                '$addFields' => [
                    'nama_pakan' => [
                        '$ifNull' => [
                            ['$arrayElemAt' => ['$pakan.nama_pakan', 0]],
                            '',
                        ],
                    ],
                ],
            ],
            ['$project' => ['pakan' => 0]],
        ];
    }
}
