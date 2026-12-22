<?php

use MongoDB\BSON\UTCDateTime;
use MongoDB\Operation\FindOneAndUpdate;

/**
 * Repository catatan harian di MongoDB.
 *
 * Tabel pemberian_pakan dan panen_telur digabung jadi satu dokumen
 * catatan_harian, hasil panen di-embed karena relasinya one-to-one dan
 * selalu dibaca bersamaan:
 *
 *   { _id: 12, kandang: "A1", id_pakan: 1, jumlah_pakan_kg: 5.0,
 *     tanggal: "2026-10-27",
 *     panen: { jumlah_telur: 120, berat_telur_kg: 7.2 },
 *     created_at: UTCDateTime }
 *
 * Logika trigger trg_cek_pakan, trg_mutasi_pakan, dan stored procedure
 * sp_catatan_harian pindah ke method create() di bawah.
 */
class CatatanHarianRepository
{
    private function catatan()
    {
        return Mongo::collection('catatan_harian');
    }

    private function petakan(array $dokumen): array
    {
        return [
            'id_beri' => (int) $dokumen['_id'],
            'kandang' => (string) $dokumen['kandang'],
            'jumlah_pakan_kg' => round((float) $dokumen['jumlah_pakan_kg'], 2),
            'tanggal' => (string) $dokumen['tanggal'],
            'jumlah_telur' => (int) ($dokumen['panen']['jumlah_telur'] ?? 0),
            'berat_telur_kg' => round((float) ($dokumen['panen']['berat_telur_kg'] ?? 0), 2),
            'id_pakan' => (int) $dokumen['id_pakan'],
            'nama_pakan' => (string) ($dokumen['nama_pakan'] ?? ''),
        ];
    }

    public function all(): array
    {
        // Pengganti JOIN tiga tabel: $lookup ke koleksi pakan untuk nama_pakan.
        $cursor = $this->catatan()->aggregate([
            ['$sort' => ['_id' => -1]],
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
        ]);

        return array_map(fn (array $d) => $this->petakan($d), iterator_to_array($cursor));
    }

    public function create(array $data): ?array
    {
        $idPakan = (int) $data['id_pakan'];
        $jumlah = round((float) $data['jumlah_pakan_kg'], 2);
        $pakan = Mongo::collection('pakan');

        // Pengganti trg_cek_pakan + trg_mutasi_pakan dalam satu operasi atomik:
        // filter stok_kg >= jumlah memastikan stok cukup, $inc memotongnya.
        // Kalau stok kurang, tidak ada dokumen yang cocok dan stok tidak berubah.
        $sebelum = $pakan->findOneAndUpdate(
            ['_id' => $idPakan, 'stok_kg' => ['$gte' => $jumlah]],
            [[
                '$set' => [
                    'stok_kg' => ['$round' => [['$add' => ['$stok_kg', -$jumlah]], 2]],
                    'updated_at' => new UTCDateTime(),
                ],
            ]],
            ['returnDocument' => FindOneAndUpdate::RETURN_DOCUMENT_BEFORE]
        );

        if ($sebelum === null) {
            if ($pakan->countDocuments(['_id' => $idPakan], ['limit' => 1]) === 0) {
                throw new RuntimeException('pakan tidak ditemukan');
            }

            throw new StokTidakCukupException('stok pakan tidak mencukupi');
        }

        $stokSebelum = round((float) $sebelum['stok_kg'], 2);
        $idBeri = Mongo::nextId('catatan_harian');

        try {
            // Pengganti sp_catatan_harian: pemberian + panen satu dokumen,
            // jadi tidak ada lagi keadaan setengah tersimpan.
            $this->catatan()->insertOne([
                '_id' => $idBeri,
                'kandang' => (string) $data['kandang'],
                'id_pakan' => $idPakan,
                'jumlah_pakan_kg' => $jumlah,
                'tanggal' => (string) $data['tanggal'],
                'panen' => [
                    'jumlah_telur' => (int) $data['jumlah_telur'],
                    'berat_telur_kg' => round((float) $data['berat_telur_kg'], 2),
                ],
                'created_at' => new UTCDateTime(),
            ]);

            Mongo::collection('log_stok_pakan')->insertOne([
                '_id' => Mongo::nextId('log_stok_pakan'),
                'id_pakan' => $idPakan,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => round($stokSebelum - $jumlah, 2),
                'keterangan' => "Pemberian #$idBeri - Kandang {$data['kandang']}",
                'tanggal' => new UTCDateTime(),
            ]);
        } catch (Throwable $e) {
            // Kompensasi pengganti ROLLBACK: kembalikan stok yang sudah terpotong
            // dan hapus catatan kalau sempat tersimpan sebelum log gagal.
            $pakan->updateOne(['_id' => $idPakan], ['$inc' => ['stok_kg' => $jumlah]]);
            $this->catatan()->deleteOne(['_id' => $idBeri]);

            throw $e;
        }

        $dokumen = $this->catatan()->findOne(['_id' => $idBeri]);
        $dokumen['nama_pakan'] = (string) $sebelum['nama_pakan'];

        return $this->petakan($dokumen);
    }
}
