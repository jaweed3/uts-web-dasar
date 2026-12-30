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

    private function pakan(): Collection
    {
        return Mongo::collection('pakan');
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
            [
                ['$match' => ['deleted_at' => ['$exists' => false]]],
                ['$sort' => ['_id' => -1]],
            ],
            PakanLookup::stages()
        ));

        return array_map(fn (array $d) => $this->petakan($d), iterator_to_array($cursor));
    }

    public function find(int $id): ?array
    {
        $cursor = $this->catatan()->aggregate(array_merge(
            [['$match' => ['_id' => $id, 'deleted_at' => ['$exists' => false]]]],
            PakanLookup::stages()
        ));

        $hasil = iterator_to_array($cursor);

        return $hasil === [] ? null : $this->petakan($hasil[0]);
    }

    private function potongStok(int $idPakan, float $jumlah): array
    {
        $sebelum = $this->pakan()->findOneAndUpdate(
            [
                '_id' => $idPakan,
                'stok_kg' => ['$gte' => $jumlah],
                'deleted_at' => ['$exists' => false],
            ],
            [[
                '$set' => [
                    'stok_kg' => ['$round' => [['$add' => ['$stok_kg', -$jumlah]], 2]],
                    'updated_at' => new UTCDateTime(),
                ],
            ]],
            ['returnDocument' => FindOneAndUpdate::RETURN_DOCUMENT_BEFORE]
        );

        if ($sebelum === null) {
            $ada = $this->pakan()->countDocuments(
                ['_id' => $idPakan, 'deleted_at' => ['$exists' => false]],
                ['limit' => 1]
            ) > 0;

            if (!$ada) {
                throw new RuntimeException('pakan tidak ditemukan');
            }

            throw new StokTidakCukupException('stok pakan tidak mencukupi');
        }

        return $sebelum;
    }

    private function tambahStok(int $idPakan, float $jumlah): ?array
    {
        return $this->pakan()->findOneAndUpdate(
            ['_id' => $idPakan, 'deleted_at' => ['$exists' => false]],
            [[
                '$set' => [
                    'stok_kg' => ['$round' => [['$add' => ['$stok_kg', $jumlah]], 2]],
                    'updated_at' => new UTCDateTime(),
                ],
            ]],
            ['returnDocument' => FindOneAndUpdate::RETURN_DOCUMENT_BEFORE]
        );
    }

    public function create(array $data): ?array
    {
        $idPakan = (int) $data['id_pakan'];
        $jumlah = round((float) $data['jumlah_pakan_kg'], 2);

        $sebelum = $this->potongStok($idPakan, $jumlah);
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
            $this->pakan()->updateOne(['_id' => $idPakan], ['$inc' => ['stok_kg' => $jumlah]]);
            $this->catatan()->deleteOne(['_id' => $idBeri]);

            throw $e;
        }

        $dokumen = $this->catatan()->findOne(['_id' => $idBeri]);
        $dokumen['nama_pakan'] = (string) $sebelum['nama_pakan'];

        return $this->petakan($dokumen);
    }

    public function update(int $id, array $data): ?array
    {
        $lama = $this->catatan()->findOne([
            '_id' => $id,
            'deleted_at' => ['$exists' => false],
        ]);

        if ($lama === null) {
            return null;
        }

        $pakanLamaId = (int) $lama['id_pakan'];
        $pakanBaruId = (int) $data['id_pakan'];
        $jumlahLama = round((float) $lama['jumlah_pakan_kg'], 2);
        $jumlahBaru = round((float) $data['jumlah_pakan_kg'], 2);

        $perubahan = [
            'kandang' => (string) $data['kandang'],
            'id_pakan' => $pakanBaruId,
            'jumlah_pakan_kg' => $jumlahBaru,
            'tanggal' => (string) $data['tanggal'],
            'panen' => [
                'jumlah_telur' => (int) $data['jumlah_telur'],
                'berat_telur_kg' => round((float) $data['berat_telur_kg'], 2),
            ],
            'updated_at' => new UTCDateTime(),
        ];

        $catatanLog = [];

        if ($pakanBaruId === $pakanLamaId) {
            $delta = round($jumlahBaru - $jumlahLama, 2);

            if ($delta > 0) {
                $sebelum = $this->potongStok($pakanLamaId, $delta);
                $stokSebelum = round((float) $sebelum['stok_kg'], 2);
                $catatanLog[] = [
                    $pakanLamaId,
                    $stokSebelum,
                    $stokSebelum - $delta,
                    "Penyesuaian catatan #$id - Kandang {$data['kandang']}",
                ];
            } elseif ($delta < 0) {
                $tambah = abs($delta);
                $sebelum = $this->tambahStok($pakanLamaId, $tambah);

                if ($sebelum === null) {
                    throw new RuntimeException('pakan tidak ditemukan');
                }

                $stokSebelum = round((float) $sebelum['stok_kg'], 2);
                $catatanLog[] = [
                    $pakanLamaId,
                    $stokSebelum,
                    $stokSebelum + $tambah,
                    "Penyesuaian catatan #$id - Kandang {$data['kandang']}",
                ];
            }

            try {
                $this->catatan()->updateOne(['_id' => $id], ['$set' => $perubahan]);
            } catch (Throwable $e) {
                if ($delta > 0) {
                    $this->pakan()->updateOne(['_id' => $pakanLamaId], ['$inc' => ['stok_kg' => $delta]]);
                } elseif ($delta < 0) {
                    $this->pakan()->updateOne(['_id' => $pakanLamaId], ['$inc' => ['stok_kg' => -abs($delta)]]);
                }

                throw $e;
            }
        } else {
            $sebelumBaru = $this->potongStok($pakanBaruId, $jumlahBaru);
            $sebelumLama = $this->tambahStok($pakanLamaId, $jumlahLama);

            if ($sebelumLama === null) {
                $this->pakan()->updateOne(['_id' => $pakanBaruId], ['$inc' => ['stok_kg' => $jumlahBaru]]);
                throw new RuntimeException('pakan lama tidak ditemukan');
            }

            try {
                $this->catatan()->updateOne(['_id' => $id], ['$set' => $perubahan]);
            } catch (Throwable $e) {
                $this->pakan()->updateOne(['_id' => $pakanBaruId], ['$inc' => ['stok_kg' => $jumlahBaru]]);
                $this->pakan()->updateOne(['_id' => $pakanLamaId], ['$inc' => ['stok_kg' => -$jumlahLama]]);

                throw $e;
            }

            $stokLamaSebelum = round((float) $sebelumLama['stok_kg'], 2);
            $stokBaruSebelum = round((float) $sebelumBaru['stok_kg'], 2);

            $catatanLog[] = [
                $pakanLamaId,
                $stokLamaSebelum,
                $stokLamaSebelum + $jumlahLama,
                "Pembatalan catatan #$id - Kandang {$lama['kandang']}",
            ];
            $catatanLog[] = [
                $pakanBaruId,
                $stokBaruSebelum,
                $stokBaruSebelum - $jumlahBaru,
                "Pemberian #$id - Kandang {$data['kandang']}",
            ];
        }

        foreach ($catatanLog as $baris) {
            $this->log->catat(...$baris);
        }

        return $this->find($id);
    }

    public function delete(int $id): bool
    {
        $lama = $this->catatan()->findOne([
            '_id' => $id,
            'deleted_at' => ['$exists' => false],
        ]);

        if ($lama === null) {
            return false;
        }

        $sekarang = new UTCDateTime();
        $ubah = $this->catatan()->updateOne(
            ['_id' => $id, 'deleted_at' => ['$exists' => false]],
            ['$set' => ['deleted_at' => $sekarang, 'updated_at' => $sekarang]]
        );

        if ($ubah->getModifiedCount() === 0) {
            return false;
        }

        $idPakan = (int) $lama['id_pakan'];
        $jumlah = round((float) $lama['jumlah_pakan_kg'], 2);
        $sebelum = $this->tambahStok($idPakan, $jumlah);

        if ($sebelum !== null) {
            $stokSebelum = round((float) $sebelum['stok_kg'], 2);
            $this->log->catat(
                $idPakan,
                $stokSebelum,
                $stokSebelum + $jumlah,
                "Penghapusan catatan #$id - Kandang {$lama['kandang']}"
            );
        }

        return true;
    }
}