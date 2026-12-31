# Deploy SiKandang di pc-putih

Target: https://pemweb.wedjaw.my.id

Stack sengaja ringan, tanpa Docker:

- PHP built-in server satu proses menyajikan frontend statis dan API
  (`deploy/router.php`, port lokal 8080).
- MongoDB lokal, bind 127.0.0.1 saja, tidak terekspos publik.
- Satu Cloudflare Tunnel `sikandang-pemweb` ke `127.0.0.1:8080`.
- Semua jalan sebagai systemd user service user `wedjaw` di WSL,
  linger aktif supaya tetap jalan tanpa sesi login.

Unit ada di `deploy/systemd/`, disalin ke `~/.config/systemd/user/`.
Token tunnel disimpan di `~/.config/sikandang/tunnel-token` (mode 600),
tidak pernah masuk repo.

## Autodeploy

Push ke `master` memicu GitHub Actions workflow `Deploy SiKandang`
di self-hosted runner `pc-putih-sikandang` (label `sikandang`).
Workflow menjalankan `deploy/deploy.sh`: pull, composer install,
setup/seed MongoDB (idempotent), restart service web, health check
`GET /sikandang/api/health` (rute publik, tetap mengecek koneksi MongoDB).

Runner dipilih dibanding webhook atau pull berkala karena pc-putih
tidak punya IP publik yang bisa dihubungi GitHub, dan runner
langsung bereaksi saat push tanpa server tambahan yang harus dijaga.

## Sesi login di balik Cloudflare Tunnel

Cloudflare meneruskan request HTTPS ke PHP lokal lewat HTTP dan mengisi
header `X-Forwarded-Proto: https`. `Auth::start()` membacanya lalu memakai
cookie sesi `sikandang_session` dengan `Secure` + `SameSite=None` supaya
tetap terkirim; di akses HTTP lokal (`127.0.0.1:8080`) cookie memakai
`SameSite=Lax`. Karena frontend dan API disajikan dari origin yang sama oleh
`deploy/router.php`, cookie sesi langsung bekerja tanpa CORS.

## Catatan DNS

`pemweb.wedjaw.my.id` harus berupa CNAME proxied ke hostname tunnel
`*.cfargotunnel.com` milik tunnel `sikandang-pemweb`. Bila subdomain
masih menempel ke Worker lama, lepaskan custom domain Worker itu
dulu, lalu buat CNAME-nya.
