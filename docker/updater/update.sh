#!/bin/bash
# Prüft regelmäßig GitHub auf neue Commits und baut die App bei Änderungen neu.

REPO_DIR="${REPO_DIR:-/opt/werkzeugverwaltung}"
BRANCH="${BRANCH:-main}"
INTERVAL="${INTERVAL:-120}"
ONLY_OFF_HOURS="${ONLY_OFF_HOURS:-false}"

git config --global --add safe.directory "$REPO_DIR"
cd "$REPO_DIR" || { echo "Ordner $REPO_DIR nicht gefunden"; exit 1; }

log() { echo "$(date '+%F %T') $*"; }

# Laut docs/deployment.md nur außerhalb der Arbeitszeit (Mo–Fr 6–18 Uhr) deployen
in_working_hours() {
  local dow hour
  dow=$(date +%u); hour=$((10#$(date +%H)))
  [ "$dow" -le 5 ] && [ "$hour" -ge 6 ] && [ "$hour" -lt 18 ]
}

log "Updater gestartet: $REPO_DIR, Branch $BRANCH, alle ${INTERVAL}s, nur außerhalb Arbeitszeit: $ONLY_OFF_HOURS"

while true; do
  if git fetch origin "$BRANCH" --quiet; then
    LOCAL=$(git rev-parse HEAD)
    REMOTE=$(git rev-parse "origin/$BRANCH")

    if [ "$LOCAL" != "$REMOTE" ]; then
      if [ "$ONLY_OFF_HOURS" = "true" ] && in_working_hours; then
        log "Neuer Commit vorhanden, warte bis nach 18 Uhr"
      else
        log "Neuer Commit ${REMOTE:0:7} gefunden, aktualisiere..."
        git reset --hard "origin/$BRANCH"
        if docker compose up -d --build app worker scheduler; then
          log "Update fertig"
        else
          log "Build FEHLGESCHLAGEN, alte Container laufen weiter"
        fi
        docker image prune -f > /dev/null
      fi
    fi
  else
    log "git fetch fehlgeschlagen (Netzwerk?)"
  fi
  sleep "$INTERVAL"
done
