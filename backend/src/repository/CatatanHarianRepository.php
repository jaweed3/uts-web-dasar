<?php

use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;
use MongoDB\Operation\FindOneAndUpdate;

class CatatanHarianRepository
{
    private LogStokRepository $log;

    public function __construct()
    {
        $this->log = new LogStokRepository();
    }

    private function catatan(): Collection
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
        $cursor = $this->catatan()->aggregate(array_merge(
            [['$sort' => ['_id' => -1]]],
            PakanLookup::stages()
        ));

        return array_map(fn (array $d) => $this->petakan($d), iterator_to_array($cursor));
    }

    public function create(array $data): ?array
    {
        $idPakan = (int) $data['id_pakan'];
        $jumlah = round((float) $data['jumlah_pakan_kg'], 2);
        $pakan = Mongo::collection('pakan');

        // Cek dan potong stok atomik: kalau stok kurang, dokumen tidak berubah.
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

            $this->log->catat(
                $idPakan,
                $stokSebelum,
                $stokSebelum - $jumlah,
                "Pemberian #$idBeri - Kandang {$data['kandang']}"
            );
        } catch (Throwable $e) {
            // Kompensasi manual karena MongoDB standalone tidak punya transaksi multi-dokumen.
            $pakan->updateOne(['_id' => $idPakan], ['$inc' => ['stok_kg' => $jumlah]]);
            $this->catatan()->deleteOne(['_id' => $idBeri]);

            throw $e;
        }

        $dokumen = $this->catatan()->findOne(['_id' => $idBeri]);
        $dokumen['nama_pakan'] = (string) $sebelum['nama_pakan'];

        return $this->petakan($dokumen);
    }
}
