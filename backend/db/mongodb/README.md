# SiKandang — Database MongoDB

Desain database MongoDB SiKandang dan alasan keputusannya, ditulis
eksplisit karena sekalian dipakai untuk UAS Basis Data 2 (NoSQL). Dulu
skemanya relasional (MariaDB) dengan trigger dan stored procedure;
seluruh logikanya sekarang ada di koleksi MongoDB dan kode aplikasi.

## Struktur file

| File | Isi |
| --- | --- |
| `setup.php` | orkestrator: buat koleksi, pasang validator, indeks, seed |
| `schema.php` | validator `$jsonSchema` per koleksi |
| `seed.php` | data seed pakan dan admin |
| `cli.php` | guard CLI + pemuat kode aplikasi untuk script di folder ini |
| `test-users.php` | uji manual `UserRepository` |

## Pemetaan tabel ke koleksi

| MariaDB (dulu) | MongoDB | Keputusan |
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

Tiga logika yang dulu hidup di database sekarang pindah ke repository.
Semua penulisan `log_stok_pakan` lewat satu pintu, `LogStokRepository`,
sedangkan `$lookup` nama pakan dipakai bersama lewat `core/PakanLookup`:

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

Penambahan stok lewat `PUT /pakan/{id}` dan stok awal pakan baru juga
ikut tercatat di `log_stok_pakan`.

## Indeks

Dibuat oleh `setup.php` (idempotent, aman dijalankan ulang):

| Koleksi | Indeks | Alasan |
| --- | --- | --- |
| `pakan` | `nama_pakan` unik | Cegah nama pakan ganda |
| `catatan_harian` | `id_pakan` | Cek pakan terpakai sebelum hapus, `$lookup` |
| `catatan_harian` | `tanggal` menurun | Daftar catatan terbaru |
| `log_stok_pakan` | `id_pakan`, `_id` menurun | Riwayat per pakan dan urutan terbaru |

## Validasi dokumen

`schema.php` mendefinisikan validator `$jsonSchema` per koleksi dan
`setup.php` yang memasangnya, pengganti `NOT NULL` dan `CHECK` di SQL:
`stok_kg >= 0`, `jumlah_pakan_kg > 0`,
`jumlah_telur >= 0`, dan seterusnya. Validasi di aplikasi tetap jalan
duluan, validator ini pagar terakhir di sisi database.

## Koleksi users, fondasi auth

Bagian database untuk login. Session, cookie, halaman login, dan
penguncian endpoint adalah pekerjaan backend/frontend, fondasinya di
sini supaya tinggal dipakai.

```json
{
  "_id": 1,
  "username": "admin",
  "password_hash": "$2y$10$...",
  "nama": "Administrator",
  "role": "admin",
  "created_at": "2026-12-22T16:00:00.000Z",
  "updated_at": "2026-12-22T16:00:00.000Z"
}
```

- `username` unik (indeks `username_unik`), selalu huruf kecil,
  pola `^[a-z0-9_.-]+$` ditegakkan validator `$jsonSchema`.
- `password_hash` hasil `password_hash(..., PASSWORD_BCRYPT)`.
  Password asli tidak pernah disimpan dan tidak pernah dikembalikan
  repository ke layer atas.
- `role` hanya `admin` atau `petugas`, ditegakkan validator dan
  `UserRepository::create()`.
- `setup.php` men-seed satu admin demo kalau koleksi users kosong:
  username `admin`, password awal `sikandang123`, bisa dioverride
  lewat env `SIKANDANG_ADMIN_PASSWORD` sebelum setup pertama.
  Password awal ini **wajib diganti** setelah login pertama.

### Cara backend memakainya

```php
$users = new UserRepository();

// Login: null berarti gagal, balas 401 tanpa membedakan sebabnya.
$user = $users->verifyPassword($_POST['username'], $_POST['password']);
if ($user === null) {
    Response::json(['error' => 'Username atau password salah'], 401);
}

// Sukses: simpan identitas ke session, cookie yang mengikatnya.
session_start();
session_regenerate_id(true);
$_SESSION['user'] = $user; // id_user, username, nama, role
```

Saran untuk backend: pakai session cookie PHP biasa, bukan JWT,
aplikasinya satu server. Endpoint yang mengubah data (POST, PUT,
DELETE pakan dan catatan) wajib memeriksa `$_SESSION['user']` dan
membalas 401 kalau kosong, GET boleh tetap publik. Cookie session
atur `httponly` dan `samesite=Lax`, dan `secure` kalau sudah HTTPS.
Ganti password tersedia lewat
`$users->changePassword($username, $passwordLama, $passwordBaru)`,
buat user baru lewat `$users->create(...)` yang melempar
`UsernameSudahDipakaiException` kalau username bentrok.

Uji manual layer ini: `php db/mongodb/test-users.php` di database
lokal.
