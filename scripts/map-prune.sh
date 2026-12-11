#!/usr/bin/env bash
# Löscht alte Kartenversionen, lokal oder auf dem Server. Die aktive Version (map/current)
# bleibt immer erhalten, dazu die neuesten weiteren Versionen bis zur Anzahl --keep.
#
#   scripts/map-prune.sh                 lokal: data/map/versions/ (behält 3: aktive + 2 weitere)
#   scripts/map-prune.sh --server        auf dem Server: <Document Root>/map/versions/ (behält 2)
#   Optionen: --keep N   Anzahl Versionen insgesamt, die bleiben (mindestens 1)
#             --dry-run  nur anzeigen, was gelöscht würde
#             --yes      ohne Rückfrage löschen
#             --data-dir DIR   anderes Datenverzeichnis (lokal)
#
# Ohne --yes wird vor dem Löschen nachgefragt; ohne Terminal (z. B. in einem Cronjob) wird dann
# nur angezeigt. Lokal ist der Standard eine Version mehr, weil zu einer KI-Version (…-ki) meist
# noch ihre Originalversion gehört. Server-Zugang wie bei map-upload.sh aus deploy.env.

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_DIR="$(dirname "$SCRIPT_DIR")"
DATA_DIR="${LEONIDA_DATA_DIR:-$PROJECT_DIR/data}"
SERVER=0
KEEP=""
DRY_RUN=0
YES=0

while [[ $# -gt 0 ]]; do
    case "$1" in
        --server) SERVER=1; shift ;;
        --keep) KEEP="$2"; shift 2 ;;
        --dry-run) DRY_RUN=1; shift ;;
        --yes|-y) YES=1; shift ;;
        --data-dir) DATA_DIR="$2"; shift 2 ;;
        -h|--help) sed -n '2,15p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
        *) echo "Unbekannte Option: $1 (siehe --help)" >&2; exit 2 ;;
    esac
done

if [[ $SERVER -eq 1 ]]; then
    KEEP="${KEEP:-${LEONIDA_MAP_KEEP_SERVER:-2}}"
else
    KEEP="${KEEP:-${LEONIDA_MAP_KEEP_LOCAL:-3}}"
fi
[[ "$KEEP" =~ ^[0-9]+$ && "$KEEP" -ge 1 ]] || { echo "FEHLER: --keep braucht eine Zahl ab 1." >&2; exit 2; }

# Liefert die zu löschenden Versionen (eine pro Zeile). Läuft lokal oder per ssh auf dem Server.
# Nur Ordnernamen aus harmlosen Zeichen; die aktive Version wird nie ausgegeben.
LIST_SCRIPT='
set -e
cd "$1" 2>/dev/null || { echo "FEHLER: $1 nicht gefunden" >&2; exit 3; }
[ -L current ] || { echo "FEHLER: $1/current fehlt, ohne aktive Version wird nichts gelöscht" >&2; exit 3; }
cur="$(basename "$(readlink current)")"
[ -d "versions/$cur" ] || { echo "FEHLER: aktive Version $cur liegt nicht unter versions/" >&2; exit 3; }
for d in versions/*/; do [ -d "$d" ] && basename "$d"; done \
    | grep -E "^[A-Za-z0-9._-]+$" | grep -vxF "$cur" | sort -r | tail -n "+$2" || true
'

if [[ $SERVER -eq 1 ]]; then
    CONFIG="$PROJECT_DIR/deploy.env"
    [[ -f "$CONFIG" ]] || { echo "FEHLER: $CONFIG fehlt (Vorlage: deploy.env.example)." >&2; exit 1; }
    # shellcheck source=/dev/null
    source "$CONFIG"
    : "${LEONIDA_SSH_HOST:?in deploy.env setzen}"
    : "${LEONIDA_SSH_USER:?in deploy.env setzen}"
    : "${LEONIDA_REMOTE_DIR:?in deploy.env setzen (absoluter Pfad)}"
    MAP="${LEONIDA_PUBLIC_DIR:-$LEONIDA_REMOTE_DIR/shared}/map"
    WHERE="$LEONIDA_SSH_HOST:$MAP"
    SSH=(ssh -p "${LEONIDA_SSH_PORT:-222}" "$LEONIDA_SSH_USER@$LEONIDA_SSH_HOST")
    run_list() { "${SSH[@]}" "bash -s -- '$MAP' '$KEEP'" <<< "$LIST_SCRIPT"; }
    run_delete() { "${SSH[@]}" "cd '$MAP/versions' && rm -rf -- $*"; }
else
    MAP="$DATA_DIR/map"
    WHERE="$MAP"
    run_list() { bash -c "$LIST_SCRIPT" _ "$MAP" "$KEEP"; }
    run_delete() { (cd "$MAP/versions" && rm -rf -- "$@"); }
fi

# bricht bei Fehlern der Liste ab (z. B. keine aktive Version), statt „nichts zu tun“ zu melden
LIST="$(run_list)"
OLD=()
while IFS= read -r line; do [[ -n "$line" ]] && OLD+=("$line"); done <<< "$LIST"

echo "==> Kartenversionen in $WHERE/versions/ (behalten: aktive + $((KEEP - 1)) weitere)"
if [[ ${#OLD[@]} -eq 0 ]]; then
    echo "    Nichts zu löschen."
    exit 0
fi
printf '    löschen: %s\n' "${OLD[@]}"

if [[ $DRY_RUN -eq 1 ]]; then
    echo "==> Probelauf, nichts gelöscht."
    exit 0
fi
if [[ $YES -ne 1 ]]; then
    if [[ ! -t 0 ]]; then
        echo "==> Ohne Terminal und ohne --yes wird nichts gelöscht."
        exit 0
    fi
    read -r -p "    Diese ${#OLD[@]} Version(en) löschen? [J/n] " answer
    [[ -z "$answer" || "$answer" == "j" || "$answer" == "J" ]] || { echo "==> Nichts gelöscht."; exit 0; }
fi
# Namen sind oben auf [A-Za-z0-9._-] beschränkt, können also unverändert in den Befehl
run_delete "${OLD[@]}"
echo "==> ${#OLD[@]} alte Version(en) gelöscht."
