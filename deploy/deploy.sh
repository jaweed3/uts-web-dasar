#!/bin/bash
# Autodeploy SiKandang di pc-putih (WSL user wedjaw). Ringan: PHP built-in
# server satu proses, MongoDB lokal, satu cloudflared tunnel.
set -euo pipefail
export HOME=/home/wedjaw
REPO=/home/wedjaw/uts-web-dasar
PHP=/home/wedjaw/opt/bin/php
cd "$REPO"
git pull --ff-only
cd backend
[ -f .env ] || cp .env.example .env
"$PHP" /home/wedjaw/opt/composer.phar install --no-dev --no-interaction
"$PHP" db/mongodb/setup.php
cd "$REPO"
systemctl --user restart sikandang-web.service
for i in $(seq 1 15); do
  if curl -fsS http://127.0.0.1:8080/sikandang/api/health >/dev/null; then
    echo "health check OK"
    exit 0
  fi
  sleep 1
done
echo "health check GAGAL" >&2
exit 1
