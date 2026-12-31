<?php

use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;
use MongoDB\Operation\FindOneAndUpdate;

class PakanRepository
{
    private LogStokRepository $log;

    public function __construct()
    {
        $this->log = new LogStokRepository();
    }

    private function pakan(): Collection
    {
        return Mongo::collection('pakan');
    }

    /** Semua query pakan dibatasi pemiliknya: data user lain tidak terlihat. */
    private function filterAktif(int $userId): array
    {
        return ['user_id' => $userId, 'deleted_at' => ['$exists' => false]];
    }

    private function petakan(array $dokumen): array
    {
        return [
            'id_pakan' => (int) $dokumen['_id'],
            'nama_pakan' => (string) $dokumen['nama_pakan'],
            'stok_kg' => round((float) $dokumen['stok_kg'], 2),
        ];
    }

    public function all(int $userId): array
    {
        $cursor = $this->pakan()->find($this->filterAktif($userId), ['sort' => ['_id' => 1]]);

        return array_map(fn (array $d) => $this->petakan($d), iterator_to_array($cursor));
    }

    public function find(int $userId, int $id): ?array
    {
        $dokumen = $this->pakan()->findOne(['_id' => $id] + $this->filterAktif($userId));

        return $dokumen === null ? null : $this->petakan($dokumen);
    }

    public function create(int $userId, string $namaPakan, float $stokAwal): array
    {
        $id = Mongo::nextId('pakan');
        $sekarang = new UTCDateTime();

        $this->pakan()->insertOne([
            '_id' => $id,
            'user_id' => $userId,
            'nama_pakan' => $namaPakan,
            'stok_kg' => round($stokAwal, 2),
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ]);

        if ($stokAwal > 0) {
            $this->log->catat($userId, $id, 0.0, $stokAwal, "Stok awal $namaPakan");
        }

        return $this->find($userId, $id);
    }

    public function update(int $userId, int $id, ?string $namaPakan, ?float $tambahStok): void
    {
        $tambahan = round($tambahStok ?? 0.0, 2);

        $sebelum = $this->pakan()->findOneAndUpdate(
            ['_id' => $id] + $this->filterAktif($userId),
            [[
                '$set' => [
                    'nama_pakan' => $namaPakan === null
                        ? '$nama_pakan'
                        : ['$literal' => $namaPakan],
                    'stok_kg' => ['$round' => [['$add' => ['$stok_kg', $tambahan]], 2]],
                    'updated_at' => new UTCDateTime(),
                ],
            ]],
            ['returnDocument' => FindOneAndUpdate::RETURN_DOCUMENT_BEFORE]
        );

        if ($sebelum !== null && $tambahan > 0) {
            $stokSebelum = round((float) $sebelum['stok_kg'], 2);
            $this->log->catat(
                $userId,
                $id,
                $stokSebelum,
                $stokSebelum + $tambahan,
                "Penambahan stok manual ($tambahan kg)"
            );
        }
    }

    public function dipakaiDiCatatan(int $userId, int $id): bool
    {
        return Mongo::collection('catatan_harian')->countDocuments(
            ['user_id' => $userId, 'id_pakan' => $id, 'deleted_at' => ['$exists' => false]],
            ['limit' => 1]
        ) > 0;
    }

    public function delete(int $userId, int $id): int
    {
        $sekarang = new UTCDateTime();

        $sebelum = $this->pakan()->findOneAndUpdate(
            ['_id' => $id] + $this->filterAktif($userId),
            ['$set' => ['deleted_at' => $sekarang, 'updated_at' => $sekarang]],
            ['returnDocument' => FindOneAndUpdate::RETURN_DOCUMENT_BEFORE]
        );

        if ($sebelum === null) {
            return 0;
        }

        // Sisa stok yang ikut terhapus tetap tercatat di riwayat supaya
        // audit stok tidak kehilangan jejak. Keterangan diawali
        // "Penghapusan pakan" agar kartu total tidak menghitungnya
        // sebagai stok terpakai.
        $this->log->catat(
            $userId,
            $id,
            round((float) $sebelum['stok_kg'], 2),
            0.0,
            "Penghapusan pakan {$sebelum['nama_pakan']} (sisa stok dihapus)"
        );

        return 1;
    }
}