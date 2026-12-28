<?php

use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;

class LogStokRepository
{
    private function log(): Collection
    {
        return Mongo::collection('log_stok_pakan');
    }

    public function catat(int $idPakan, float $stokSebelum, float $stokSesudah, string $keterangan): void
    {
        $this->log()->insertOne([
            '_id' => Mongo::nextId('log_stok_pakan'),
            'id_pakan' => $idPakan,
            'stok_sebelum' => round($stokSebelum, 2),
            'stok_sesudah' => round($stokSesudah, 2),
            'keterangan' => $keterangan,
            'tanggal' => new UTCDateTime(),
        ]);
    }

    public function hapusByPakan(int $idPakan): void
    {
        $this->log()->deleteMany(['id_pakan' => $idPakan]);
    }
}
