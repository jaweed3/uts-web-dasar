# SiKandang — Database MongoDB

Migrasi database SiKandang dari MariaDB ke MongoDB. Migrasi ini sekalian
dipakai untuk UAS Basis Data 2 (NoSQL), jadi keputusan desainnya ditulis
eksplisit di sini, bukan cuma hasil akhir kodenya.

File SQL lama di `backend/db/*.sql` **tidak dihapus**. Statusnya sekarang
legacy: referensi skema relasional asal dan bahan perbandingan di laporan.
Jalur aktif aplikasi adalah MongoDB.

## Pemetaan tabel ke koleksi

| MariaDB (legacy) | MongoDB | Keputusan |
| --- | --- | --- |
| `pakan` | koleksi `pakan` | Dokumen master, satu dokumen per jenis pakan |
| `pemberian_pakan` + `panen_telur` | koleksi `catatan_harian` | Digabung jadi satu dokumen, panen di-embed |
| `log_stok_pakan` | koleksi `log_stok_pakan` | Koleksi audit terpisah, append-only |
| `AUTO_INCREMENT` | koleksi `counters` | Counter atomik per koleksi |
| Trigger + stored procedure | Kode aplikasi (repository) | MongoDB tidak punya trigger/SP setara |

### Kenapa pemberian dan panen digabung

Di skema relasional, `panen_telur.id_beri` itu UNIQUE, jadi relasinya
one-to-one: satu pemberian pakan menghasilkan maksimal satu catatan panen,
dan keduanya selalu dibaca bersamaan oleh endpoint `GET /catatan-harian`
(yang dulu JOIN tiga tabel). Di MongoDB pola itu adalah kandidat embed
klasik: data yang selalu diakses bersama dan tidak pernah berdiri sendiri
disimpan dalam satu dokumen.

```json
{
  "_id": 12,
  "kandang": "A1",
  "id_pakan": 1,
  "jumlah_pakan_kg": 5.0,
  "tanggal": "2026-10-27",
  "panen": {
    "jumlah_telur": 120,
    "berat_telur_kg": 7.2
  },
  "created_at": "2026-10-27T01:00:00.000Z"
}
```

Sebaliknya `pakan` **tidak** di-embed ke catatan. Stok pakan berubah terus
dan dibaca dari banyak tempat, jadi pakan tetap koleksi master dan catatan
menyimpan referensi `id_pakan`. Nama pakan diambil saat baca lewat
aggregation `$lookup`, jadi ganti nama pakan langsung tercermin di catatan
dan riwayat lama, sama seperti JOIN dulu.

`log_stok_pakan` juga tetap terpisah karena sifatnya append-only dan
volumenya tumbuh tanpa batas. Meng-embed log ke dokumen pakan akan membuat
dokumen pakan membengkak dan kena batas 16 MB.

## ID tetap integer

Kontrak API frontend memakai `id_pakan`, `id_beri`, dan `id_log` berupa
angka. Supaya frontend tidak perlu diubah, `_id` dokumen memakai integer
yang sama, dihasilkan dari koleksi `counters` dengan operasi atomik:

```javascript
db.counters.findOneAndUpdate(
  { _id: "pakan" },
  { $inc: { seq: 1 } },
  { upsert: true, returnDocument: "after" }
)
```

Ini pengganti `AUTO_INCREMENT`. `findOneAndUpdate` dengan `$inc` itu atomik,
jadi dua request bersamaan tidak akan dapat nomor yang sama.

## Pengganti trigger dan stored procedure

Tiga logika yang dulu hidup di database sekarang pindah ke repository:

| Dulu (MariaDB) | Sekarang (MongoDB + PHP) |
| --- | --- |
| `trg_cek_pakan` menolak stok kurang | `findOneAndUpdate` dengan filter `stok_kg >= jumlah` |
| `trg_mutasi_pakan` potong stok + tulis log | `$inc` stok dalam operasi yang sama, lalu insert log |
| `sp_catatan_harian` transaksi atomik | Urutan operasi dengan kompensasi (rollback manual) |

Poin pentingnya: cek stok dan potong stok sekarang **satu operasi atomik**.
Filter `stok_kg: { $gte: jumlah }` dan update `$inc: { stok_kg: -jumlah }`
dijalankan MongoDB sebagai satu kesatuan pada satu dokumen, jadi tidak ada
celah race condition antara membaca stok dan memotongnya. Kalau filter
tidak cocok, dokumen tidak berubah sama sekali dan aplikasi membalas 422.

Transaksi multi-dokumen MongoDB butuh replica set. Supaya tetap jalan di
MongoDB standalone (instalasi lokal biasa, MongoDB Atlas free tier juga
replica set tapi lokal sering standalone), urutannya dibuat bisa
dikompensasi: stok dipotong dulu secara atomik, lalu catatan dan log
ditulis. Kalau penulisan catatan gagal, stok dikembalikan dengan `$inc`
balik. Di laporan UAS ini layak disebut sebagai trade-off: konsistensi
dijaga di level aplikasi, bukan di level database.

Satu perbaikan sekalian: penambahan stok lewat `PUT /pakan/{id}` dan stok
awal pakan baru sekarang ikut tercatat di `log_stok_pakan`. Di versi
MariaDB ini belum tercatat karena tidak ada trigger `AFTER UPDATE`.

## Indeks

Dibuat oleh `setup.php` (idempotent, aman dijalankan ulang):

| Koleksi | Indeks | Alasan |
| --- | --- | --- |
| `pakan` | `nama_pakan` unik | Cegah nama pakan ganda |
| `catatan_harian` | `id_pakan` | Cek pakan terpakai sebelum hapus, `$lookup` |
| `catatan_harian` | `tanggal` menurun | Daftar catatan terbaru |
| `log_stok_pakan` | `id_pakan`, `_id` menurun | Riwayat per pakan dan urutan terbaru |

## Validasi dokumen

`setup.php` juga memasang `$jsonSchema` validator per koleksi, pengganti
`NOT NULL` dan `CHECK` di SQL: `stok_kg >= 0`, `jumlah_pakan_kg > 0`,
`jumlah_telur >= 0`, dan seterusnya. Validasi di aplikasi tetap jalan
duluan, validator ini pagar terakhir di sisi database.
