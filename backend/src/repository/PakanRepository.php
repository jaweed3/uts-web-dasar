<?php

use MongoDB\BSON\UTCDateTime;
use MongoDB\Operation\FindOneAndUpdate;

/**
 * Repository pakan di MongoDB.
 *
 * Bentuk dokumen:
 *   { _id: 1, nama_pakan: "Konsentrat", stok_kg: 100.0,
 *     created_at: UTCDateTime, updated_at: UTCDateTime }
 *
 * _id integer dipertahankan dari skema lama supaya kontrak API frontend
 * (id_pakan berupa angka) tidak berubah.
 */
class PakanRepository
{
    private function pakan()
    {
        return Mongo::collection('pakan');
    }

    private function petakan(array $dokumen): array
    {
        return [
            'id_pakan' => (int) $dokumen['_id'],
            'nama_pakan' => (string) $dokumen['nama_pakan'],
            'stok_kg' => round((float) $dokumen['stok_kg'], 2),
        ];
    }

    public function all(): array
    {
        $cursor = $this->pakan()->find([], ['sort' => ['_id' => 1]]);

        return array_map(fn (array $d) => $this->petakan($d), iterator_to_array($cursor));
    }

    public function find(int $id): ?array
    {
        $dokumen = $this->pakan()->findOne(['_id' => $id]);

        return $dokumen === null ? null : $this->petakan($dokumen);
    }

    public function create(string $namaPakan, float $stokAwal): array
    {
        $id = Mongo::nextId('pakan');
        $sekarang = new UTCDateTime();

        $this->pakan()->insertOne([
            '_id' => $id,
            'nama_pakan' => $namaPakan,
            'stok_kg' => round($stokAwal, 2),
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ]);

        if ($stokAwal > 0) {
            $this->catatLog($id, 0.0, round($stokAwal, 2), "Stok awal $namaPakan");
        }

        return $this->find($id);
    }

    public function update(int $id, ?string $namaPakan, ?float $tambahStok): void
    {
        $tambahan = round($tambahStok ?? 0.0, 2);

        // Satu operasi atomik: ganti nama (kalau diisi) dan tambah stok.
        // Dokumen sebelum update dikembalikan untuk bahan log stok.
        $sebelum = $this->pakan()->findOneAndUpdate(
            ['_id' => $id],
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
            $this->catatLog(
                $id,
                $stokSebelum,
                round($stokSebelum + $tambahan, 2),
                "Penambahan stok manual ($tambahan kg)"
            );
        }
    }

    /** Pengganti cek foreign key: pakan yang sudah dipakai catatan tidak boleh dihapus. */
    public function dipakaiDiCatatan(int $id): bool
    {
        return Mongo::collection('catatan_harian')->countDocuments(
            ['id_pakan' => $id],
            ['limit' => 1]
        ) > 0;
    }

    public function delete(int $id): int
    {
        $hasil = $this->pakan()->deleteOne(['_id' => $id]);

        if ($hasil->getDeletedCount() > 0) {
            // Log ikut dibersihkan, sama seperti perilaku mode demo frontend.
            Mongo::collection('log_stok_pakan')->deleteMany(['id_pakan' => $id]);
        }

        return $hasil->getDeletedCount();
    }

    private function catatLog(int $idPakan, float $sebelum, float $sesudah, string $keterangan): void
    {
        Mongo::collection('log_stok_pakan')->insertOne([
            '_id' => Mongo::nextId('log_stok_pakan'),
            'id_pakan' => $idPakan,
            'stok_sebelum' => $sebelum,
            'stok_sesudah' => $sesudah,
            'keterangan' => $keterangan,
            'tanggal' => new UTCDateTime(),
        ]);
    }
}
