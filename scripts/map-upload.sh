#!/usr/bin/env bash
# Lädt die aktive lokale Kartenversion auf das Webhosting und schaltet sie dort um.
#
#   scripts/map-upload.sh [--data-dir DIR] [--no-activate] [--no-prune] [--dry-run]
#
# Liest die Zugangsdaten aus deploy.env (Vorlage: deploy.env.example).
# Unveränderte Kacheln werden auf dem Server per Hardlink aus der dort aktiven Version
# übernommen, es werden also nur geänderte Dateien übertragen.
# Nach dem Umschalten werden alte Kartenversionen aufgeräumt (scripts/map-prune.sh, mit
# Rückfrage): auf dem Server bleiben die aktive und die vorherige, lokal die aktive und zwei
# weitere. --no-prune lässt das aus.

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_DIR="$(dirname "$SCRIPT_DIR")"
DATA_DIR="${LEONIDA_DATA_DIR:-$PROJECT_DIR/data}"
ACTIVATE=1
PRUNE=1
DRY_RUN=""

while [[ $# -gt 0 ]]; do
    case "$1" in
        --data-dir) DATA_DIR="$2"; shift 2 ;;
        --no-activate) ACTIVATE=0; shift ;;
        --no-prune) PRUNE=0; shift ;;
        --dry-run) DRY_RUN="--dry-run"; shift ;;
        -h|--help) sed -n '2,12p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
        *) echo "Unbekannte Option: $1" >&2; exit 2 ;;
    esac
done

CONFIG="$PROJECT_DIR/deploy.env"
[[ -f "$CONFIG" ]] || { echo "FEHLER: $CONFIG fehlt (Vorlage: deploy.env.example)." >&2; exit 1; }
# shellcheck source=/dev/null
source "$CONFIG"
: "${LEONIDA_SSH_HOST:?in deploy.env setzen}"
: "${LEONIDA_SSH_USER:?in deploy.env setzen}"
: "${LEONIDA_REMOTE_DIR:?in deploy.env setzen (absoluter Pfad)}"
LEONIDA_SSH_PORT="${LEONIDA_SSH_PORT:-222}"
[[ "$LEONIDA_REMOTE_DIR" == /* ]] || { echo "FEHLER: LEONIDA_REMOTE_DIR muss ein absoluter Pfad sein." >&2; exit 1; }

CURRENT="$DATA_DIR/map/current"
[[ -L "$CURRENT" ]] || { echo "FEHLER: Keine aktive Kartenversion. Zuerst scripts/map-import.sh." >&2; exit 1; }
VERSION="$(basename "$(readlink "$CURRENT")")"
# Liegt lokal eine neuere Version, die nicht aktiv ist? Dann würde die ältere hochgeladen.
NEWER="$("$SCRIPT_DIR/lib/map-newer.sh" "$DATA_DIR/map")"
if [[ -n "$NEWER" ]]; then
    echo "Achtung: Lokal aktiv ist $VERSION, es gibt aber die neuere Version $NEWER."
    echo "  Erst aktivieren und testen: ln -sfn versions/$NEWER $CURRENT"
    if [[ -t 0 ]]; then
        read -r -p "  Trotzdem $VERSION hochladen? [j/N] " answer
        [[ "$answer" == "j" || "$answer" == "J" ]] || { echo "==> Abgebrochen."; exit 1; }
    else
        echo "==> Abgebrochen (ohne Terminal keine Rückfrage möglich)." >&2; exit 1
    fi
fi
SOURCE="$(cd "$CURRENT" && pwd -P)"
REMOTE_MAP="${LEONIDA_PUBLIC_DIR:-$LEONIDA_REMOTE_DIR/shared}/map"
SSH=(ssh -p "$LEONIDA_SSH_PORT" "$LEONIDA_SSH_USER@$LEONIDA_SSH_HOST")

echo "==> Kartenversion $VERSION hochladen nach $LEONIDA_SSH_HOST:$REMOTE_MAP/versions/$VERSION"
"${SSH[@]}" "mkdir -p '$REMOTE_MAP/versions/$VERSION'"
REMOTE_CURRENT="$("${SSH[@]}" "cd '$REMOTE_MAP' 2>/dev/null && [ -L current ] && cd current && pwd -P || true")"
LINK_DEST=""
if [[ -n "$REMOTE_CURRENT" && "$(basename "$REMOTE_CURRENT")" != "$VERSION" ]]; then
    LINK_DEST="--link-dest=$REMOTE_CURRENT/"
    echo "    unveränderte Kacheln werden aus $(basename "$REMOTE_CURRENT") übernommen"
fi
# KI-hochgerechnete Stufen sind groß (viele Dateien): vorher Umfang zeigen und nachfragen
UPSCALED="$(python3 -c 'import json,sys; m=json.load(open(sys.argv[1])); print(" ".join("%s:%s:%s" % (s["id"], s["tiles"], s["bytes"]) for s in m["tileSets"] if s.get("upscaled")))' "$SOURCE/manifest.json")"
if [[ -n "$UPSCALED" && -z "$DRY_RUN" ]]; then
    for entry in $UPSCALED; do
        IFS=: read -r name count bytes <<< "$entry"
        echo "    Achtung: Tile-Set $name enthält KI-hochgerechnete Stufen: $count Kacheln, $((bytes / 1024 / 1024)) MB insgesamt."
    done
    echo "    Neu übertragen werden nur die Zusatzstufen. Dateianzahl-Grenze des Webhostings vorher prüfen."
    read -r -p "    Trotzdem hochladen? [j/N] " answer
    [[ "$answer" == "j" || "$answer" == "J" ]] || { echo "==> Abgebrochen."; exit 1; }
fi
rsync -a --delete $DRY_RUN ${LINK_DEST:+"$LINK_DEST"} \
    -e "ssh -p $LEONIDA_SSH_PORT" "$SOURCE/" \
    "$LEONIDA_SSH_USER@$LEONIDA_SSH_HOST:$REMOTE_MAP/versions/$VERSION/"

if [[ -n "$DRY_RUN" ]]; then
    echo "==> Probelauf beendet, nichts umgeschaltet."
elif [[ $ACTIVATE -eq 1 ]]; then
    "${SSH[@]}" "ln -sfn 'versions/$VERSION' '$REMOTE_MAP/current'"
    echo "==> Auf dem Server aktiv: $VERSION"
    RPHP="${LEONIDA_REMOTE_PHP:-php}"
    "${SSH[@]}" "cd '$LEONIDA_REMOTE_DIR/current' 2>/dev/null && $RPHP artisan leonida:map-register" \
        || echo "    Hinweis: Anwendung noch nicht deployt – Kartenversion wird beim nächsten deploy.sh registriert."
    if [[ $PRUNE -eq 1 ]]; then
        "$SCRIPT_DIR/map-prune.sh" --server || echo "    Hinweis: Aufräumen auf dem Server fehlgeschlagen, später mit scripts/map-prune.sh --server."
        "$SCRIPT_DIR/map-prune.sh" --data-dir "$DATA_DIR" || echo "    Hinweis: Lokales Aufräumen fehlgeschlagen, später mit scripts/map-prune.sh."
    else
        echo "    Alte Versionen bleiben liegen; aufräumen mit scripts/map-prune.sh --server bzw. scripts/map-prune.sh."
    fi
else
    echo "==> Hochgeladen, aber nicht aktiviert."
fi
