# SiKandang API — Bruno OpenCollection

Collection minimal untuk API SiKandang.

## Import ke Bruno

1. Di Bruno, pilih **Open Collection** dan pilih folder `sikandang-bruno-opencollection`.
2. Pilih environment **Local**.
3. Sesuaikan `baseUrl` di `environments/local.yml` dengan alamat backend PHP kalian.

## Endpoints

Publik:

- `GET /health`
- `POST /login`
- `POST /logout`
- `GET /me`

Wajib login (cookie sesi dari `POST /login`; tanpa sesi dibalas `401`):

- `GET /pakan`
- `POST /pakan`
- `GET /pakan/:id`
- `PUT /pakan/:id`
- `DELETE /pakan/:id`
- `GET /catatan-harian`
- `POST /catatan-harian`
- `PUT /catatan-harian/:id`
- `DELETE /catatan-harian/:id`
- `GET /riwayat-stok`
- `GET /cuaca`

## Catatan

- Route lengkap dan status code mengikuti `backend/README.md`.
- Folder `auth/` berisi request login, logout, me, dan health. Jalankan
  **Login** lebih dulu di Bruno supaya cookie sesi `sikandang_session`
  tersimpan dan request data berikutnya tidak dibalas `401`. Ganti password
  placeholder di body login dengan password akun hasil seed.
- Request login memakai kredensial asli; jangan commit password asli ke file
  collection.
- `POST /catatan-harian` mengembalikan HTTP `201` ketika sukses, `422` kalau stok kurang.
- Request `POST /catatan-harian` mencatat pemberian pakan dan panen telur dalam satu dokumen.
