#!/bin/sh
# Gibt die neueste Kartenversion unter MAP_DIR/versions/ aus, wenn sie neuer ist als die aktive
# (MAP_DIR/current), sonst nichts. Zu einer gtadb-Version wird die KI-Version (…-ki) bevorzugt.
#
#   scripts/lib/map-newer.sh MAP_DIR
#
# POSIX-sh, damit es auch im Docker-Container (docker/php/dev-start.sh) läuft.

MAP_DIR="${1:?MAP_DIR fehlt}"
[ -d "$MAP_DIR/versions" ] || exit 0

base() { b="${1%-ki-test}"; echo "${b%-ki}"; }

ACTIVE=""
[ -L "$MAP_DIR/current" ] && ACTIVE="$(base "$(basename "$(readlink "$MAP_DIR/current")")")"

# Versionsnamen beginnen mit JJJJMMTT, also ist die Sortierung nach Namen chronologisch
NEWEST="$(for d in "$MAP_DIR"/versions/*/; do [ -d "$d" ] && base "$(basename "$d")"; done \
    | grep -E '^[0-9]{8}-' | sort | tail -n 1)"
[ -n "$NEWEST" ] || exit 0
if [ -n "$ACTIVE" ]; then
    # nur melden, wenn die neueste wirklich nach der aktiven kommt
    [ "$NEWEST" = "$ACTIVE" ] && exit 0
    [ "$(printf '%s\n%s\n' "$NEWEST" "$ACTIVE" | sort | tail -n 1)" = "$NEWEST" ] || exit 0
fi

if [ -d "$MAP_DIR/versions/$NEWEST-ki" ]; then echo "$NEWEST-ki"; else echo "$NEWEST"; fi
