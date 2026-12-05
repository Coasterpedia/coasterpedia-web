#!/usr/bin/env bash
#
# Upgrade test on the DR Pi: a writable copy of production on an image that
# isn't live yet (docker-compose.upgrade-test.yml).
#
#   dr/upgrade-test.sh up [--search] [--force]
#       Restore the latest backup into a fresh stack, start it, run update.php.
#       --search also starts OpenSearch (empty until `search`).
#   dr/upgrade-test.sh search [--limit N]
#       Build the search index from scratch, timed. Starts OpenSearch first if
#       `up` didn't. --limit stops each indexing pass after N pages.
#   dr/upgrade-test.sh run <script> [args]
#       A maintenance script as www-data, e.g. `run runJobs` or
#       `run CirrusSearch:ForceSearchIndex --help`.
#   dr/upgrade-test.sh shell      A shell in the MediaWiki container.
#   dr/upgrade-test.sh status     What's running.
#   dr/upgrade-test.sh down       Stop everything and delete the copy.
#
# Run it on the Pi from a checkout of the branch under test, not from the DR's
# own checkout. It reads that one's .env and versions.env (DR_DIR, default
# ~/coasterpedia-web) for the data and secrets paths and the dr image, and needs
# only docker and curl on the host: the restore runs in the dr image, which has
# age and the mariadb client.
#
# Images default to the tags CI pushes for a branch named upgrade-test: run
# deploy.yml by hand on that branch and it builds and pushes every image, but
# deploys nothing (only develop deploys). Override with MEDIAWIKI_TEST_IMAGE and
# OPENSEARCH_TEST_IMAGE.

set -euo pipefail

SCRIPT="$(readlink -f "${BASH_SOURCE[0]}")"
CHECKOUT="$(dirname "$(dirname "$SCRIPT")")"
PROJECT=coasterpedia-upgrade
ROOT_PW=upgrade
DR_DIR="${DR_DIR:-$HOME/coasterpedia-web}"
URL=http://127.0.0.1:8147

log() { echo "[upgrade-test $(date +%H:%M:%S)] $*"; }
die() { echo "[upgrade-test] $*" >&2; exit 1; }

# ---------------------------------------------------------------------------
# Inside the dr image: restore the newest dump and replay the binlogs to now.
# The same steps as dr/drill.sh 2-5; keep the two in step.
# ---------------------------------------------------------------------------
restore() {
  : "${DUMP_DIR:?}" "${BINLOG_DIR:?}" "${AGE_KEY_FILE:?}" "${DB_HOST:?}" "${ROOT_PW:?}"
  local latest header log_file log_pos files lag
  latest="$(ls -1t "${DUMP_DIR}"/daily/coasterpedia-db-*.sql.gz.age 2>/dev/null | head -1 || true)"
  [ -n "$latest" ] || die "No encrypted wiki dump in ${DUMP_DIR}/daily"
  log "Base dump: $(basename "$latest")"

  header="$(set +o pipefail; age -d -i "$AGE_KEY_FILE" "$latest" | gunzip | head -c 65536 || true)"
  log_file="$(sed -n "s/.*MASTER_LOG_FILE='\([^']*\)'.*/\1/p" <<<"$header" | head -1)"
  log_pos="$( sed -n "s/.*MASTER_LOG_POS=\([0-9]*\).*/\1/p"    <<<"$header" | head -1)"
  [ -n "$log_file" ] && [ -n "$log_pos" ] || die "No binlog coordinate in the dump header"
  [ -f "${BINLOG_DIR}/${log_file}" ] || die "Binlog ${log_file} is missing locally, so replay can't start"

  log "Restoring (the slow part)"
  {
    echo "SET SESSION unique_checks=0;"
    echo "SET SESSION foreign_key_checks=0;"
    echo "SET SESSION sql_log_bin=0;"
    age -d -i "$AGE_KEY_FILE" "$latest" | gunzip
  } | mariadb -h "$DB_HOST" -u root -p"$ROOT_PW" --max-allowed-packet=1G

  # Wiki database only, as in the drill: cargo_db and coasterpedia_tools stay
  # as the dump left them, a few hours behind the wiki.
  mapfile -t files < <(
    find "$BINLOG_DIR" -maxdepth 1 -name 'mariadb-bin.[0-9]*' -printf '%f\n' \
      | sort | awk -v start="$log_file" '$0 >= start'
  )
  log "Replaying ${#files[@]} binlog(s) from ${log_file}:${log_pos}"
  ( cd "$BINLOG_DIR" && mariadb-binlog --database=coasterpedia --start-position="$log_pos" "${files[@]}" ) \
    | mariadb -h "$DB_HOST" -u root -p"$ROOT_PW"

  lag="$(mariadb -h "$DB_HOST" -u root -p"$ROOT_PW" -N -B \
    -e "SELECT TIMESTAMPDIFF(SECOND, ts, UTC_TIMESTAMP()) FROM coasterpedia.dr_heartbeat WHERE id=1;" || true)"
  log "Restored. The copy is ${lag:-an unknown number of} seconds behind production."
}

if [ "${1:-}" = "_restore" ]; then
  restore
  exit 0
fi

# ---------------------------------------------------------------------------
# On the Pi.
# ---------------------------------------------------------------------------

# A value from a KEY=value env file, without sourcing it.
envval() {
  sed -n "s/^[[:space:]]*$2=//p" "$1" | tail -n 1 | sed -e 's/^"\(.*\)"$/\1/' -e "s/^'\(.*\)'$/\1/"
}

[ -f "$DR_DIR/.env" ] && [ -f "$DR_DIR/versions.env" ] \
  || die "No .env and versions.env in $DR_DIR. Set DR_DIR to the DR's own checkout."
DATA_DIR="$(envval "$DR_DIR/.env" DATA_DIR)"
SECRETS_DIR="$(envval "$DR_DIR/.env" SECRETS_DIR)"
DR_IMAGE="$(envval "$DR_DIR/versions.env" DR_IMAGE)"
[ -n "$DATA_DIR" ] && [ -n "$SECRETS_DIR" ] && [ -n "$DR_IMAGE" ] \
  || die "DATA_DIR, SECRETS_DIR or DR_IMAGE is missing from $DR_DIR"

compose() {
  docker compose -p "$PROJECT" --env-file "$DR_DIR/.env" \
    --project-directory "$CHECKOUT" -f "$CHECKOUT/docker-compose.upgrade-test.yml" \
    --profile search "$@"
}
mw() { compose exec -T -u www-data mediawiki php maintenance/run.php "$@"; }

timed() {
  local start=$SECONDS
  "$@"
  log "Took $(( (SECONDS - start) / 60 )) min $(( (SECONDS - start) % 60 )) s: $*"
}

preflight() {
  local force=$1 now root free_gb avail_mb
  # The DR jobs need the memory: mirror 03:30, drill 04:00, images 05:00.
  now=$((10#$(date +%H%M)))
  if [ "$now" -ge 320 ] && [ "$now" -le 530 ] && [ "$force" != 1 ]; then
    die "The nightly drill runs between 03:30 and 05:30. Try later, or pass --force."
  fi
  root="$(docker info -f '{{.DockerRootDir}}')"
  free_gb=$(( $(df -Pk "$root" | awk 'NR==2 {print $4}') / 1024 / 1024 ))
  if [ "$free_gb" -lt 20 ] && [ "$force" != 1 ]; then
    die "Only ${free_gb} GB free under $root. The restored database needs about 20 GB. Pass --force to try anyway."
  fi
  avail_mb="$(awk '/MemAvailable/ {print int($2/1024)}' /proc/meminfo)"
  [ "$avail_mb" -ge 2500 ] || log "Warning: only ${avail_mb} MB of memory available. The stack needs about 2.5 GB, and OpenSearch another 1 GB."
}

up() {
  local search=0 force=0 i
  for arg in "$@"; do
    case "$arg" in
      --search) search=1 ;;
      --force)  force=1 ;;
      *) die "Unknown option for up: $arg" ;;
    esac
  done
  preflight "$force"
  if docker volume inspect "${PROJECT}_mariadb" >/dev/null 2>&1; then
    die "A copy already exists. Run '$0 down' first."
  fi

  log "Pulling images"
  compose pull mediawiki $([ "$search" = 1 ] && echo opensearch)
  # The DR's own dr container already runs this image, so it's normally here.
  docker image inspect "ghcr.io/coasterpedia/coasterpedia-web/dr@${DR_IMAGE}" >/dev/null 2>&1 \
    || docker pull -q "ghcr.io/coasterpedia/coasterpedia-web/dr@${DR_IMAGE}" >/dev/null

  log "Starting MariaDB"
  compose up -d mariadb
  for i in $(seq 1 60); do
    compose exec -T mariadb mariadb -u root -p"$ROOT_PW" -e 'SELECT 1' >/dev/null 2>&1 && break
    [ "$i" -eq 60 ] && die "MariaDB never became ready"
    sleep 5
  done

  timed docker run --rm --network "${PROJECT}_default" \
    -v "$SECRETS_DIR:$SECRETS_DIR:ro" \
    -v "$DATA_DIR:$DATA_DIR:ro" \
    -v "$SCRIPT:/opt/upgrade-test.sh:ro" \
    -e DUMP_DIR="$DATA_DIR/db-backups" \
    -e BINLOG_DIR="$DATA_DIR/binlogs" \
    -e AGE_KEY_FILE="$SECRETS_DIR/age-backup.key" \
    -e DB_HOST=mariadb \
    -e ROOT_PW="$ROOT_PW" \
    "ghcr.io/coasterpedia/coasterpedia-web/dr@${DR_IMAGE}" \
    bash /opt/upgrade-test.sh _restore

  # The copy has no OATH_SECRET_KEY, so it can't read anyone's two-factor
  # secrets, and OATHAuth's step in update.php stops when it tries to
  # re-encrypt them. Removing them here also lets 2FA accounts log in.
  log "Removing two-factor devices from the copy"
  compose exec -T mariadb mariadb -u root -p"$ROOT_PW" -e \
    "DELETE FROM coasterpedia.mw_oathauth_devices; DELETE FROM coasterpedia.mw_oathauth_user_handles;"

  log "Starting MediaWiki"
  compose up -d redis mailpit mediawiki $([ "$search" = 1 ] && echo opensearch)
  sleep 10
  log "Running update.php"
  timed mw update --quick

  for i in $(seq 1 40); do
    curl -fsS -m 10 -o /dev/null "$URL/wiki/Main_Page" 2>/dev/null && break
    [ "$i" -eq 40 ] && die "MediaWiki never served the main page. Check: docker logs ${PROJECT}-mediawiki-1"
    sleep 5
  done
  mw version 2>/dev/null | head -1 || true

  cat <<EOF

The copy is up. From your Mac:
  ssh -L 8147:127.0.0.1:8147 -L 8025:127.0.0.1:8025 <pi>
Then open http://localhost:8147/wiki/Main_Page (the wiki) and
http://localhost:8025 (every email the copy sends).

Your production password works. Two-factor authentication is off on the copy
(it has no OATH_SECRET_KEY to read the secrets with).

There's no jobrunner. After saving edits: $0 run runJobs
$([ "$search" = 1 ] && echo "Search is empty until you run: $0 search")

Tear it down before 03:20, and when you're done: $0 down
EOF
}

search() {
  local limit=() i
  case "${1:-}" in
    --limit) [ -n "${2:-}" ] || die "--limit needs a number"; limit=(--limit "$2") ;;
    "") ;;
    *) die "Unknown option for search: $1" ;;
  esac
  compose ps --status running --services | grep -qx mediawiki \
    || die "The copy isn't running. Start it with '$0 up'."
  if ! compose ps --status running --services | grep -qx opensearch; then
    log "Starting OpenSearch"
    compose pull opensearch
    compose up -d opensearch
  fi
  for i in $(seq 1 60); do
    compose exec -T mediawiki curl -fsS -m 5 http://opensearch:9200 >/dev/null 2>&1 && break
    [ "$i" -eq 60 ] && die "OpenSearch never answered. Check: docker logs ${PROJECT}-opensearch-1"
    sleep 5
  done
  compose exec -T mediawiki curl -fsS http://opensearch:9200 | grep -E '"number"|"distribution"' || true

  # The order in the comment on production's opensearch service.
  timed mw CirrusSearch:UpdateSearchIndexConfig
  timed mw CirrusSearch:ForceSearchIndex --skipLinks --indexOnSkip "${limit[@]}"
  timed mw CirrusSearch:ForceSearchIndex --skipParse "${limit[@]}"
  timed mw CirrusSearch:UpdateSuggesterIndex
}

cmd="${1:-}"
[ $# -gt 0 ] && shift
case "$cmd" in
  up)     up "$@" ;;
  search) search "$@" ;;
  run)    [ $# -gt 0 ] || die "run needs a maintenance script name"; mw "$@" ;;
  shell)  compose exec -u www-data mediawiki sh ;;
  status) compose ps ;;
  down)
    log "Removing the stack and deleting the copy"
    compose down -v --remove-orphans
    ;;
  *) sed -n '3,17p' "$SCRIPT"; exit 1 ;;
esac
