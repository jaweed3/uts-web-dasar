<?php

use MongoDB\BSON\UTCDateTime;

/**
 * Repository riwayat stok di MongoDB.
 *
 * Koleksi log_stok_pakan bersifat append-only. Nama pakan diambil lewat
 * $lookup saat baca, jadi riwayat lama ikut menampilkan nama terbaru,
 * sama seperti JOIN log_stok_pakan ke pakan di versi MariaDB.
 */
class RiwayatStokRepository
{
    private function petakan(array $dokumen): array
    {
        $tanggal = $dokumen['tanggal'] ?? null;

        if ($tanggal instanceof UTCDateTime) {
            $tanggal = $tanggal->toDateTime()
                ->setTimezone(new DateTimeZone('Asia/Jakarta'))
                ->format('Y-m-d H:i:s');
        }

        return [
            'id_log' => (int) $dokumen['_id'],
            'id_pakan' => (int) $dokumen['id_pakan'],
            'nama_pakan' => (string) ($dokumen['nama_pakan'] ?? ''),
            'stok_sebelum' => round((float) $dokumen['stok_sebelum'], 2),
            'stok_sesudah' => round((float) $dokumen['stok_sesudah'], 2),
            'keterangan' => (string) $dokumen['keterangan'],
            'tanggal' => (string) $tanggal,
        ];
    }

    private function ambil(array $filter): array
    {
        $pipeline = [];

        if ($filter !== []) {
            $pipeline[] = ['$match' => $filter];
        }

        $pipeline[] = ['$sort' => ['_id' => -1]];
        $pipeline[] = [
            '$lookup' => [
                'from' => 'pakan',
                'localField' => 'id_pakan',
                'foreignField' => '_id',
                'as' => 'pakan',
            ],
        ];
        $pipeline[] = [
            '$addFields' => [
                'nama_pakan' => [
                    '$ifNull' => [
                        ['$arrayElemAt' => ['$pakan.nama_pakan', 0]],
                        '',
                    ],
                ],
            ],
        ];
        $pipeline[] = ['$project' => ['pakan' => 0]];

        $cursor = Mongo::collection('log_stok_pakan')->aggregate($pipeline);

        return array_map(fn (array $d) => $this->petakan($d), iterator_to_array($cursor));
    }

    public function all(): array
    {
        return $this->ambil([]);
    }

    public function byPakan(int $idPakan): array
    {
        return $this->ambil(['id_pakan' => $idPakan]);
    }
}
