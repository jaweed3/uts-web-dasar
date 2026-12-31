# Backend SiKandang (PHP Native)

Backend API SiKandang untuk pencatatan pakan dan panen telur ayam.
Dibuat dengan PHP murni tanpa framework, memakai MongoDB. Desain koleksi
dan alasan keputusannya ada di `db/mongodb/README.md`.

## Teknologi

- PHP 8.1+ dengan ekstensi mongodb
- Library resmi mongodb/mongodb (Composer)
- MongoDB (lokal atau Atlas)
- PHP Built-in Server

## Struktur Folder

```text
backend/
├── public/index.php           entry point + routing
├── public/router.php          router untuk php -S
├── src/bootstrap.php          header HTTP (CORS + credentials) lalu muat kode + mulai sesi
├── src/load.php               daftar tunggal pemuatan config, core, repository, controller
├── src/config/config.php      baca file .env
├── src/core/Auth.php          helper sesi PHP: start, login, user, check, logout
├── src/core/Mongo.php         koneksi + counter ID (nextId, syncCounter)
├── src/core/PakanLookup.php   tahap $lookup nama_pakan untuk dua repository
├── src/core/exception/        StokTidakCukupException, UsernameSudahDipakaiException
├── src/core/                  Response, Validator
├── src/controller/            Auth, Pakan, CatatanHarian, RiwayatStok, Cuaca
├── src/repository/            seluruh akses koleksi MongoDB
└── db/mongodb/                setup.php, schema.php, seed.php, cli.php,
                               test-users.php, verify.js, README desain
```

## Konfigurasi

File `.env` ada di folder `backend/`.

```env
MONGO_URI=mongodb://127.0.0.1:27017
MONGO_DB=sikandang
PORT=8000
```

Dibaca oleh `src/config/config.php` lewat `config()`. Environment asli
dari server menang atas isi `.env`, jadi deploy tidak wajib membawa file
`.env`. `.env` masuk `.gitignore`; yang di-commit hanya `.env.example`.

Autentikasi tidak menambah variabel env baru. Sesi memakai PHP session
bawaan; kalau `session.save_path` tidak bisa ditulis, `Auth::start()`
memakai fallback `sys_get_temp_dir()/sikandang-sessions`.

## Setup Database

```bash
cd backend
composer install
php db/mongodb/setup.php
```

Script itu membuat koleksi, validator `$jsonSchema` (dari `schema.php`),
indeks, dan seed 3 jenis pakan plus satu admin (dari `seed.php`).
Idempotent, aman dijalankan ulang.

Uji manual layer users: `php db/mongodb/test-users.php`.
Verifikasi struktur database (koleksi, validator, indeks, seed, `$lookup`)
pakai [mongo-go](https://github.com/wgzhao/mongo-go): `just db-verify`,
menjalankan `db/mongodb/verify.js` (read-only, exit code 1 kalau ada yang
tidak sesuai).

Perintah `just` yang tersedia: `just db-setup`, `just db-test-users`,
`just db-verify`, `just serve`, `just api-test`.

## Menjalankan Server

Backend saja:

```bash
php -S 0.0.0.0:8000 -t backend/public backend/public/router.php
```

Base URL: `http://localhost:8000/sikandang/api`

Frontend + API dari satu origin (disarankan, cookie sesi langsung terkirim
tanpa perlu CORS):

```bash
php -S 127.0.0.1:8080 -t frontend deploy/router.php
# buka http://127.0.0.1:8080/
```

Kalau frontend dibuka dari origin lain (misal Live Server di port berbeda),
`src/bootstrap.php` memantulkan `Origin` pemanggil ke
`Access-Control-Allow-Origin` dan mengirim
`Access-Control-Allow-Credentials: true`, sedangkan `api.js` memakai
`credentials: "include"`. Cookie sesi memakai `SameSite=Lax` di HTTP; di
HTTPS (termasuk di belakang proxy dengan `X-Forwarded-Proto: https`) menjadi
`SameSite=None; Secure`.

## Daftar Endpoint

Endpoint publik (tanpa sesi):

| Method | Endpoint | Deskripsi | Status |
| --- | --- | --- | --- |
| GET | `/health` | cek koneksi MongoDB | 200, 503 |
| POST | `/login` | login, set cookie sesi | 200, 400, 401 |
| POST | `/register` | daftar akun petugas baru, langsung login | 201, 400, 422 |
| POST | `/logout` | hapus sesi + cookie | 200 |
| GET | `/me` | data user yang sedang login | 200, 401 |
| GET | `/auth/google` | mulai login Google (opsional) | 302, 503 |
| GET | `/auth/google/callback` | callback Google, set sesi | 302, 503 |
| GET | `/auth/google/status` | apakah login Google aktif | 200 |

Endpoint data (wajib login; tanpa sesi valid dibalas `401`, dan data
milik user lain dibalas `404` karena semua query dibatasi `user_id`
pemilik dari sesi):

| Method | Endpoint | Deskripsi | Status |
| --- | --- | --- | --- |
| GET | `/pakan` | semua data pakan | 200, 401 |
| POST | `/pakan` | tambah pakan baru | 201, 400, 401, 422 |
| GET | `/pakan/{id}` | detail pakan | 200, 401, 404 |
| PUT | `/pakan/{id}` | ubah nama / tambah stok | 200, 400, 401, 404, 422 |
| DELETE | `/pakan/{id}` | hapus pakan | 200, 401, 404, 422 |
| GET | `/catatan-harian` | semua catatan | 200, 401 |
| POST | `/catatan-harian` | simpan catatan | 201, 400, 401, 404, 422 |
| PUT | `/catatan-harian/{id}` | ubah catatan | 200, 400, 401, 404, 422 |
| DELETE | `/catatan-harian/{id}` | hapus catatan | 200, 401, 404, 422 |
| GET | `/riwayat-stok` | riwayat mutasi stok | 200, 401 |
| GET | `/cuaca` | cuaca terkini (Open-Meteo) | 200, 401, 502 |

Detail autentikasi ada di bagian [Autentikasi dan Sesi](#autentikasi-dan-sesi).

Body `PUT /pakan/{id}`:

```json
{"nama_pakan":"Bekatul Halus","stok_kg":10}
```

Nilai `stok_kg` adalah jumlah tambahan, jadi stok baru = stok lama + `stok_kg`.

Body `POST /catatan-harian`:

```json
{"kandang":"A1","id_pakan":1,"jumlah_pakan_kg":5,"jumlah_telur":120,"berat_telur_kg":7.2,"tanggal":"2026-10-27"}
```

## Autentikasi dan Sesi

Alur login memakai PHP session dan cookie `sikandang_session`:

1. `POST /login` dengan body `{"username":"admin","password":"..."}`.
   `AuthController` memvalidasi input lalu memanggil
   `UserRepository::verifyPassword()`. Password salah atau username tidak ada
   sama-sama dibalas `401` dengan pesan yang sama. Password tidak pernah
   dikembalikan di respons.
2. Saat sukses, `Auth::login()` menjalankan `session_regenerate_id(true)` lalu
   menyimpan `id_user`, `username`, `nama`, dan `role` di `$_SESSION`.
3. Cookie sesi memakai `HttpOnly`, `path=/`, `SameSite=Lax` di HTTP lokal dan
   `SameSite=None; Secure` di HTTPS (termasuk `X-Forwarded-Proto: https`).
4. `GET /me` mengembalikan user dari sesi (`200`) atau `401` kalau belum login.
   Frontend memakai endpoint ini untuk mendeteksi apakah backend hidup dan
   apakah user sudah login.
5. `public/index.php` menjaga semua rute data: kalau `Auth::check()` bernilai
   `false`, request dibalas `401 {"success":false,"message":"Silakan login terlebih dahulu"}`.
6. `POST /logout` mengosongkan `$_SESSION`, menghapus cookie sesi, dan
   memanggil `session_destroy()`.

Contoh uji manual dengan `curl` (cookie disimpan di `cookie.txt`):

```bash
curl -i -c cookie.txt -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"PASSWORD_ANDA"}' \
  http://localhost:8000/sikandang/api/login
curl -i -b cookie.txt http://localhost:8000/sikandang/api/me
curl -i -b cookie.txt http://localhost:8000/sikandang/api/pakan
curl -i -b cookie.txt -c cookie.txt -X POST http://localhost:8000/sikandang/api/logout
curl -i -b cookie.txt http://localhost:8000/sikandang/api/pakan   # 401 setelah logout
```

Catatan: `Access-Control-Allow-Origin` memantulkan `Origin` pemanggil dan
`Access-Control-Allow-Credentials: true` dikirim agar cookie sesi ikut
terkirim saat frontend dan API berbeda origin. Untuk produksi, sajikan
frontend dan API dari origin yang sama (`deploy/router.php`).

## Login Google (OAuth, Opsional)

Login Google memakai authorization code flow server-side dan hanya aktif
bila tiga environment variable ini terisi; kosong berarti endpoint
membalas `503`, tombol "Masuk dengan Google" disembunyikan frontend, dan
login lokal tetap jalan penuh.

```env
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=https://pemweb.wedjaw.my.id/sikandang/api/auth/google/callback
```

Langkah setup di Google Cloud Console:

1. Buat project, lalu buka **APIs & Services > OAuth consent screen**:
   tipe External, isi nama aplikasi dan email kontak, scope cukup
   `openid`, `email`, `profile`. Selama status masih Testing, hanya
   email yang didaftarkan sebagai test user yang bisa login; publish
   aplikasi agar semua akun Google bisa masuk.
2. Buka **APIs & Services > Credentials > Create credentials > OAuth
   client ID**, tipe **Web application**.
3. Isi **Authorized redirect URIs** persis:
   `https://pemweb.wedjaw.my.id/sikandang/api/auth/google/callback`
4. Salin Client ID dan Client secret ke environment server
   (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`). Secret jangan pernah
   masuk repo; yang di-commit hanya `.env.example` tanpa nilai asli.

Endpoint: `GET /auth/google` mulai alur (state anti-CSRF di sesi),
`GET /auth/google/callback` menerima code dan membuat sesi login yang
sama seperti login lokal, `GET /auth/google/status` memberi tahu
frontend apakah tombol Google perlu ditampilkan. Akun Google yang
emailnya sama dengan akun lokal dihubungkan ke akun itu; email baru
membuat akun petugas baru dengan data kosong.

## Status Code

| Code | Arti |
| --- | --- |
| 200 | berhasil |
| 201 | data berhasil dibuat |
| 204 | preflight OPTIONS |
| 400 | validasi gagal |
| 401 | belum login, atau username/password salah |
| 404 | data atau endpoint tidak ditemukan |
| 422 | stok kurang, atau pakan masih dipakai catatan |
| 500 | error server atau database |
| 503 | health check gagal (MongoDB tidak dapat dijangkau) |

## Logika Database

Semua logika database ada di repository, bukan di trigger atau stored
procedure:

| Bagian | Di mana sekarang |
| --- | --- |
| Cek + potong stok | Filter `stok_kg >= jumlah` pada `findOneAndUpdate` atomik |
| Pencatatan mutasi stok | `LogStokRepository::catat()`, dipanggil pemberian, tambah stok, dan seed |
| Pemberian + panen | Satu dokumen `catatan_harian`, kompensasi manual kalau log gagal |

Stok kurang membalas 422. Pakan yang sudah dipakai catatan tidak bisa
dihapus, juga 422, dicek manual pengganti foreign key. Penambahan stok
dan stok awal sekarang ikut tercatat di riwayat.

## Hasil Pengujian Endpoint

Pengujian `curl` awal pada `http://localhost:8000/sikandang/api` (dilakukan
sebelum guard sesi ditambahkan; setelah login/logout aktif, endpoint data
memerlukan cookie sesi dari `POST /login` dan tanpa itu dibalas `401`):

| No | Method | Endpoint | Skenario | Status |
| --- | --- | --- | --- | --- |
| 1 | OPTIONS | `/pakan` | preflight CORS | 204 |
| 2 | GET | `/pakan` | semua data | 200 |
| 3 | GET | `/pakan/1` | data ada | 200 |
| 4 | GET | `/pakan/999` | data tidak ada | 404 |
| 5 | PUT | `/pakan/2` | tambah stok 10 | 200 |
| 6 | PUT | `/pakan/2` | ganti nama | 200 |
| 7 | PUT | `/pakan/2` | body kosong | 400 |
| 8 | PUT | `/pakan/999` | id tidak ada | 404 |
| 9 | POST | `/catatan-harian` | data valid | 201 |
| 10 | GET | `/riwayat-stok` | ambil log stok | 200 |
| 11 | DELETE | `/pakan/1` | pakan dipakai catatan | 422 |
| 12 | DELETE | `/pakan/3` | pakan tidak dipakai | 200 |
| 13 | POST | `/catatan-harian` | stok kurang | 422 |
| 14 | GET | `/ngawur` | endpoint salah | 404 |

### Pengujian alur login/logout

- Backend PHP belum diuji ulang dengan `curl` setelah perubahan sesi karena
  mesin pengembangan tidak memiliki PHP; lakukan uji manual dengan contoh
  `curl` di bagian [Autentikasi dan Sesi](#autentikasi-dan-sesi) sebelum deploy.
- Frontend diuji otomatis dengan Chrome headless (30 skenario lulus) pada dua
  mode:
  - **Mode demo** (API 404 → fallback `localStorage`): guard redirect ke
    `login.html?next=...`, validasi field, login demo, chip user di navigasi,
    data beranda/pakan/catatan/riwayat tampil, logout menghapus sesi demo,
    login mengembalikan ke halaman `next`, menu mobile berisi area auth.
  - **Mode API** (mock backend dengan cookie sesi): deteksi `/me`, panel demo
    tersembunyi, pesan error kredensial salah, login menyimpan cookie
    `sikandang_session` (`HttpOnly`, `SameSite=Lax`), chip user dari `/me`,
    sesi bertahan setelah reload, logout menghapus cookie, sesi kedaluwarsa
    mengarahkan ke `login.html?next=...`.
  - Tidak ada error JavaScript di console pada kedua mode.

## Deploy

Yang perlu disiapkan sebelum deploy, di luar kode:

1. Cluster MongoDB Atlas, user database khusus aplikasi, whitelist IP
   server atau `0.0.0.0/0` bila IP hosting tidak tetap.
2. Environment variable di server: `MONGO_URI` dan `MONGO_DB`.
3. Server PHP dengan ekstensi `mongodb` dan `composer install` saat build.
4. Jalankan `php db/mongodb/setup.php` sekali terhadap database tujuan.
5. Arahkan `API_BASE_URL` di `frontend/assets/js/config.js` ke URL API, atau
   pakai `deploy/router.php` supaya frontend dan API satu origin.
6. Health check publik: `GET /sikandang/api/health` (`200` kalau MongoDB
   terjangkau, `503` kalau tidak).

Untuk deploy di server sendiri (pc-putih) lihat `deploy/README.md`.

## Catatan

- Semua akses database lewat library resmi MongoDB, tidak ada query string yang disambung dari input user.
- Prefix `/sikandang/api` dipotong di `public/index.php`.
- Routing memakai `if/elseif` di `index.php`, tanpa class Router.