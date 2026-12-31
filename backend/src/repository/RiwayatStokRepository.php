<?php

use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;

class RiwayatStokRepository
{
    private function log(): Collection
    {
        return Mongo::collection('log_stok_pakan');
    }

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
        $pipeline = array_merge($pipeline, PakanLookup::stages());

        $cursor = $this->log()->aggregate($pipeline);

        return array_map(fn (array $d) => $this->petakan($d), iterator_to_array($cursor));
    }

    public function all(int $userId): array
    {
        return $this->ambil(['user_id' => $userId]);
    }

    public function byPakan(int $userId, int $idPakan): array
    {
        return $this->ambil(['user_id' => $userId, 'id_pakan' => $idPakan]);
    }
}
