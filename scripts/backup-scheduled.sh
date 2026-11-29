#!/usr/bin/env bash
# Sauvegarde planifiée KrosmozJDR (appelée depuis le Planificateur de tâches Windows via WSL).
#
# Modes :
#   (défaut)     BDD seule — léger, 2×/jour
#   --full       BDD + storage/app + private/game — hebdo
#
# Jamais d’export seeders (fichiers versionnés) : --no-seeder-data systématique.
#
# Usage WSL :
#   bash /var/www/KrosmozJdr/scripts/backup-scheduled.sh
#   bash /var/www/KrosmozJdr/scripts/backup-scheduled.sh --full

set -euo pipefail

ROOT="/var/www/KrosmozJdr"
LOG_DIR="${ROOT}/storage/logs"
LOG_FILE="${LOG_DIR}/backup-scheduled.log"
LOCK_FILE="${ROOT}/storage/logs/backup-scheduled.lock"
MODE="db"
# 14 j + ancre mensuelle (1er backup du mois conservé) côté ProjectBackupService
RETENTION_DAYS=14
BACKUP_PATH=""

while [[ $# -gt 0 ]]; do
  case "$1" in
    --full)
      MODE="full"
      BACKUP_PATH="${ROOT}/storage/app/backups/weekly"
      shift
      ;;
    -h|--help)
      echo "Usage: $0 [--full]"
      exit 0
      ;;
    *)
      echo "Option inconnue: $1" >&2
      exit 1
      ;;
  esac
done

mkdir -p "${LOG_DIR}"
mkdir -p "${ROOT}/storage/app/backups"
if [[ -n "${BACKUP_PATH}" ]]; then
  mkdir -p "${BACKUP_PATH}"
fi

ts() { date '+%Y-%m-%d %H:%M:%S'; }

log() {
  echo "[$(ts)] $*" | tee -a "${LOG_FILE}"
}

# Verrou : une seule sauvegarde planifiée à la fois
exec 9>"${LOCK_FILE}"
if ! flock -n 9; then
  log "SKIP déjà en cours (lock ${LOCK_FILE})"
  exit 0
fi

cd "${ROOT}"

log "START mode=${MODE}"

db_ping() {
  php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    Illuminate\Support\Facades\DB::connection()->getPdo();
  ' >/dev/null 2>&1
}

# MariaDB (WSL : pas de systemd fiable)
if ! db_ping; then
  log "MariaDB injoignable — tentative service mariadb start"
  if command -v service >/dev/null 2>&1; then
    service mariadb start >/dev/null 2>&1 || true
  fi
  if command -v sudo >/dev/null 2>&1; then
    sudo -n service mariadb start >/dev/null 2>&1 || true
  fi
  sleep 2
  if ! db_ping; then
    log "ERROR base injoignable après tentative de démarrage"
    exit 1
  fi
fi

ARGS=(project:backup --no-seeder-data --skip-notify -n "--retention-days=${RETENTION_DAYS}")

if [[ "${MODE}" == "db" ]]; then
  ARGS+=(--no-storage --no-game)
else
  # full : storage + game inclus
  :
fi

if [[ -n "${BACKUP_PATH}" ]]; then
  ARGS+=(--path="${BACKUP_PATH}")
fi

set +e
php artisan "${ARGS[@]}" >>"${LOG_FILE}" 2>&1
RC=$?
set -e

if [[ ${RC} -eq 0 ]]; then
  log "OK mode=${MODE} exit=0"
  # Copie optionnelle de la dernière archive BDD vers kDrive (si le montage existe)
  KDRIVE_DEST="/mnt/c/Users/sambo/kDrive/Documents/SamyCoffreObsidian/SamyCoffre/20-Projets/KrosmozJDR/_backups"
  if [[ "${MODE}" == "db" && -d "/mnt/c/Users/sambo/kDrive" ]]; then
    mkdir -p "${KDRIVE_DEST}" 2>/dev/null || true
    LATEST="$(ls -1t "${ROOT}/storage/app/backups"/project-backup_*.zip 2>/dev/null | head -1 || true)"
    if [[ -n "${LATEST}" && -d "${KDRIVE_DEST}" ]]; then
      cp -f "${LATEST}" "${KDRIVE_DEST}/latest-db-backup.zip" 2>/dev/null && \
        log "Copie kDrive : ${KDRIVE_DEST}/latest-db-backup.zip" || \
        log "WARN copie kDrive échouée"
    fi
  fi
else
  log "ERROR mode=${MODE} exit=${RC}"
fi

exit "${RC}"
