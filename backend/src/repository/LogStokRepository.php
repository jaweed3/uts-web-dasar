<?php

use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;

/**
 * Satu-satunya penulis koleksi log_stok_pakan (append-only).
 *
 * Log mutasi stok dicatat dari tiga tempat: pemberian pakan
 * (CatatanHarianRepository), penambahan stok manual (PakanRepository),
 * dan seed awal (setup.php). Insert-nya dikumpulkan di sini supaya bentuk
 * dokumen dan penomoran _id-nya cuma didefinisikan sekali.
 */
class LogStokRepository
{
    private function log(): Collection
    {
        return Mongo::collection('log_stok_pakan');
    }

    /** Catat satu mutasi stok. Nominal dibulatkan 2 desimal seperti di dokumen pakan. */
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

    /** Log ikut dibersihkan saat pakan dihapus, sama seperti perilaku mode demo frontend. */
    public function hapusByPakan(int $idPakan): void
    {
        $this->log()->deleteMany(['id_pakan' => $idPakan]);
    }
}
