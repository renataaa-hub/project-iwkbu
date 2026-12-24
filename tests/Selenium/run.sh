#!/usr/bin/env bash
# Menjalankan seluruh tes Selenium IWKBU di lingkungan TERPISAH:
#   - database PostgreSQL baru (default: iwkbu_selenium), dihapus lagi setelah selesai
#   - folder storage sementara (upload, log, sesi), dihapus lagi setelah selesai
#   - server PHP lokal di 127.0.0.1 (default port 8010)
# Database utama (iwkbu) dan Railway TIDAK disentuh.
#
# Pemakaian (dari root proyek):
#   tests/Selenium/run.sh                 # semua tes, Chrome headless
#   HEADLESS=0 tests/Selenium/run.sh      # tampilkan jendela Chrome
#   tests/Selenium/run.sh -k pembayaran   # argumen tambahan diteruskan ke pytest
#   KEEP=1 tests/Selenium/run.sh          # jangan hapus DB/storage uji (untuk diperiksa)
set -euo pipefail

SEL_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT="$(cd "$SEL_DIR/../.." && pwd)"
PORT="${PORT:-8010}"
DB_NAME="${SELENIUM_DB:-iwkbu_selenium}"
PY="$SEL_DIR/.venv/bin/python"

if [[ "$DB_NAME" == "iwkbu" ]]; then
  echo "Menolak: database uji tidak boleh sama dengan database utama (iwkbu)." >&2
  exit 1
fi
if [[ -f "$ROOT/bootstrap/cache/config.php" ]]; then
  echo "Menolak: konfigurasi Laravel sedang di-cache (bootstrap/cache/config.php)." >&2
  echo "Jalankan 'php artisan config:clear' dulu agar database uji terpakai." >&2
  exit 1
fi
if [[ ! -x "$PY" ]]; then
  echo "Membuat virtualenv Selenium..."
  python3 -m venv "$SEL_DIR/.venv"
  "$SEL_DIR/.venv/bin/pip" install -q -r "$SEL_DIR/requirements.txt"
fi
if lsof -iTCP:"$PORT" -sTCP:LISTEN >/dev/null 2>&1; then
  echo "Port $PORT sudah dipakai. Pilih port lain: PORT=8020 tests/Selenium/run.sh" >&2
  exit 1
fi

STORAGE="$(mktemp -d "${TMPDIR:-/tmp}/iwkbu-selenium-XXXXXX")"
mkdir -p "$STORAGE"/app/{private,public} "$STORAGE"/framework/{cache/data,sessions,views,testing} "$STORAGE"/logs

export DB_DATABASE="$DB_NAME"
export LARAVEL_STORAGE_PATH="$STORAGE"
export APP_ENV=local
export APP_DEBUG=true
export APP_URL="http://127.0.0.1:$PORT"
export QUEUE_CONNECTION=sync
export MAIL_MAILER=log
export LOG_CHANNEL=single
export SUPERADMIN_EMAIL="admin@iwkbu.jasaraharja.co.id"
unset SUPERADMIN_PASSWORD || true

# variables_order harus memuat "E" agar Laravel membaca LARAVEL_STORAGE_PATH dari $_ENV.
# Tanpa ini, upload & log tes masuk ke storage/ proyek.
PHP_OPTS="-d variables_order=EGPCS"

SERVER_PID=""
cleanup() {
  if [[ -n "$SERVER_PID" ]]; then
    # PHP_CLI_SERVER_WORKERS membuat proses anak; hentikan anak-anaknya dulu, lalu induknya
    WORKERS="$(pgrep -P "$SERVER_PID" 2>/dev/null || true)"
    kill $WORKERS "$SERVER_PID" 2>/dev/null || true
    wait "$SERVER_PID" 2>/dev/null || true
  fi
  if [[ "${KEEP:-0}" == "1" ]]; then
    echo "KEEP=1: database '$DB_NAME' dan storage '$STORAGE' dibiarkan."
  else
    dropdb --if-exists "$DB_NAME" 2>/dev/null || true
    rm -rf "$STORAGE"
  fi
}
trap cleanup EXIT

echo "==> Menyiapkan database uji '$DB_NAME'"
dropdb --if-exists "$DB_NAME" 2>/dev/null || true
createdb "$DB_NAME"
(cd "$ROOT" && php $PHP_OPTS artisan migrate --force --seed -q)

echo "==> Menyalakan server uji di $APP_URL"
(cd "$ROOT/public" && PHP_CLI_SERVER_WORKERS=4 exec php $PHP_OPTS -S "127.0.0.1:$PORT" \
  "$ROOT/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php" \
  >"$STORAGE/logs/server.log" 2>&1) &
SERVER_PID=$!
for _ in $(seq 1 50); do
  curl -sf -o /dev/null "$APP_URL/up" && break
  sleep 0.2
done

MARKER="$STORAGE/.mulai"; touch "$MARKER"
rm -rf "$SEL_DIR/hasil"  # screenshot kegagalan dari run sebelumnya
echo "==> Menjalankan tes Selenium"
cd "$SEL_DIR"
set +e
BASE_URL="$APP_URL" IWKBU_LOG_FILE="$STORAGE/logs/laravel.log" \
  "$PY" -m pytest "$@"
STATUS=$?
set -e
if [[ $STATUS -ne 0 && -f "$STORAGE/logs/laravel.log" ]]; then
  echo "==> Error terakhir di log Laravel (lengkapnya: jalankan ulang dengan KEEP=1):"
  grep -E "\.(ERROR|CRITICAL|EMERGENCY):" "$STORAGE/logs/laravel.log" | tail -n 10 | cut -c1-400 || true
fi
LEAKED="$(find "$ROOT/storage/app" "$ROOT/storage/logs" -type f -newer "$MARKER" 2>/dev/null || true)"
if [[ -n "$LEAKED" ]]; then
  echo "PERINGATAN: ada file baru di storage/ proyek selama tes (seharusnya tidak):" >&2
  echo "$LEAKED" >&2
fi
exit $STATUS
