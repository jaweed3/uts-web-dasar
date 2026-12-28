# SiKandang API — Bruno OpenCollection

Collection minimal untuk API SiKandang.

## Import ke Bruno

1. Di Bruno, pilih **Open Collection** dan pilih folder `sikandang-bruno-opencollection`.
2. Pilih environment **Local**.
3. Sesuaikan `baseUrl` di `environments/local.yml` dengan alamat backend PHP kalian.

## Endpoints

- `GET /pakan`
- `POST /pakan`
- `GET /pakan/:id`
- `PUT /pakan/:id`
- `DELETE /pakan/:id`
- `GET /catatan-harian`
- `POST /catatan-harian`
- `GET /riwayat-stok`

## Catatan

- Route lengkap dan status code mengikuti `backend/README.md`.
- `POST /catatan-harian` mengembalikan HTTP `201` ketika sukses, `422` kalau stok kurang.
- Request `POST /catatan-harian` mencatat pemberian pakan dan panen telur dalam satu dokumen.
