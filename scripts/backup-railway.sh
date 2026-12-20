#!/bin/sh
# Backup IWKBU dari Railway ke laptop: database (pg_dump) + file upload (volume storage/app).
#
# Pakai:   ./scripts/backup-railway.sh
# Syarat:  railway login, folder ini sudah `railway link` ke project iwkbu,
#          SSH key terdaftar di Railway (railway ssh keys list).
# Hasil:   ~/Documents/iwkbu-backups/<tanggal>/{database.dump,storage-app.tgz}
#          Hanya bisa dibaca akun laptop ini. Backup lama dihapus, disisakan KEEP terbaru.
#
# Pulihkan database (HATI-HATI: menimpa data di Railway):
#   railway connect Postgres --tunnel-only -P 55432   (terminal lain)
#   pg_restore --no-owner --no-acl --clean --if-exists --single-transaction \
#     -h 127.0.0.1 -p 55432 -U postgres -d railway <folder>/database.dump

set -eu

BACKUP_ROOT="${BACKUP_ROOT:-$HOME/Documents/iwkbu-backups}"
KEEP="${KEEP:-8}"
STAMP="$(date +%Y%m%d-%H%M)"
DEST="$BACKUP_ROOT/$STAMP"

cd "$(dirname "$0")/.."
umask 077
mkdir -p "$DEST"

log() { printf '%s  %s\n' "$(date +%H:%M:%S)" "$*"; }
fail() { log "GAGAL: $*"; rm -rf "$DEST"; exit 1; }

log "Backup ke $DEST"

# 1. Database: pg_dump dijalankan di dalam container Postgres, hasilnya dialirkan ke laptop
log "Database..."
railway ssh -s Postgres 'pg_dump -U "$PGUSER" -d "$PGDATABASE" -Fc' > "$DEST/database.dump" 2>/dev/null \
  || fail "pg_dump di Railway"
TABLES="$(pg_restore -l "$DEST/database.dump" 2>/dev/null | grep -c 'TABLE DATA' || true)"
[ "${TABLES:-0}" -gt 0 ] || fail "file database kosong atau rusak"
log "Database OK: $TABLES tabel, $(du -h "$DEST/database.dump" | cut -f1)"

# 2. File upload (foto kunjungan, bukti bayar, SPK, Excel) di volume aplikasi
log "File upload..."
railway ssh -s iwkbu-app 'tar -czf - -C /app/storage/app .' > "$DEST/storage-app.tgz" 2>/dev/null \
  || fail "tar volume di Railway"
FILES="$(tar -tzf "$DEST/storage-app.tgz" 2>/dev/null | grep -vc '/$' || true)"
[ "${FILES:-0}" -gt 0 ] || fail "arsip file kosong atau rusak"
log "File OK: $FILES file, $(du -h "$DEST/storage-app.tgz" | cut -f1)"

# 3. Sisakan KEEP backup terbaru
ls -1d "$BACKUP_ROOT"/20*-* 2>/dev/null | sort -r | tail -n +"$((KEEP + 1))" | while read -r old; do
  rm -rf "$old" && log "Hapus backup lama: $(basename "$old")"
done

log "Selesai."
