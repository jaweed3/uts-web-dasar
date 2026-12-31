# SiKandang

<p align="center">
  <img src="assets/logo.png" alt="SiKandang" width="360">
</p>

Aplikasi pencatatan stok pakan, pemberian pakan, dan panen telur untuk
peternakan ayam skala kecil. Tugas akhir Database Systems II dan
Pemrograman Web Dasar.

## Fitur

- Landing page publik; dashboard pribadi setelah login.
- Data terisolasi per pengguna: pakan, catatan harian, dan riwayat
  stok hanya bisa diakses pemilik akunnya.
- Daftar, login, logout dengan sesi cookie `HttpOnly`; login Google
  OAuth opsional bila dikonfigurasi di server.
- Stok berkurang otomatis saat pakan diberikan, mutasi tercatat di
  riwayat, pemberian melebihi stok ditolak.
- Cuaca terkini dari API publik Open-Meteo.

## Menjalankan

Butuh PHP 8 dengan ekstensi `mongodb` dan MongoDB berjalan. Detail
konfigurasi dan setup database ada di
[backend/README.md](backend/README.md).

```bash
cd backend && composer install && php db/mongodb/setup.php && cd ..
php -S 127.0.0.1:8080 -t frontend deploy/router.php
# buka http://127.0.0.1:8080/
```

Frontend dan API disajikan dari satu origin supaya cookie sesi bekerja.

## Struktur

| Folder | Isi |
| --- | --- |
| `frontend/` | halaman, CSS, dan JavaScript |
| `backend/` | API PHP native dan akses MongoDB |
| `deploy/` | skrip deploy dan unit systemd |

Desain koleksi MongoDB ada di
[backend/db/mongodb/README.md](backend/db/mongodb/README.md), deploy
produksi di [deploy/README.md](deploy/README.md).

## Demo

Akun baru mulai dengan dashboard kosong. Data demo (Konsentrat 100 kg,
Bekatul 40 kg, Jagung Giling 75 kg) milik akun admin hasil seed;
kredensial demo disampaikan lewat teks pengumpulan, bukan di repo.
