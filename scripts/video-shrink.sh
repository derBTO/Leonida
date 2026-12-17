#!/usr/bin/env bash
# Verkleinert Videos für Hinweis-Schritte: MP4 mit H.264, das alle Browser abspielen.
# Die Datei landet neben dem Original als <name>-klein.mp4.
#
#   scripts/video-shrink.sh clip.mp4 [weitere …]
#   scripts/video-shrink.sh --von 0:05 --bis 0:25 clip.mp4     nur einen Ausschnitt
#
# Optionen:
#   --hoehe N    maximale Höhe in Pixeln (Standard 1080; 720 spart nochmal gut die Hälfte)
#   --fps N      Bilder pro Sekunde (Standard 30; PS5-Clips haben oft 60)
#   --qualitaet N  CRF 18 (sehr gut, groß) … 30 (klein); Standard 26
#   --von ZEIT / --bis ZEIT   Ausschnitt, z. B. 0:05 oder 1:02.5
#   --ohne-ton   Tonspur weglassen
#
# Braucht ffmpeg (Mac: brew install ffmpeg). Grenze auf der Seite: 20 MB, 2 Minuten.

set -euo pipefail

HEIGHT=1080
FPS=30
CRF=26
FROM=""
TO=""
AUDIO=1
LIMIT_MB=20
FILES=()

while [[ $# -gt 0 ]]; do
    case "$1" in
        --hoehe) HEIGHT="$2"; shift 2 ;;
        --fps) FPS="$2"; shift 2 ;;
        --qualitaet) CRF="$2"; shift 2 ;;
        --von) FROM="$2"; shift 2 ;;
        --bis) TO="$2"; shift 2 ;;
        --ohne-ton) AUDIO=0; shift ;;
        -h|--help) sed -n '2,17p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
        -*) echo "Unbekannte Option: $1 (siehe --help)" >&2; exit 2 ;;
        *) FILES+=("$1"); shift ;;
    esac
done

command -v ffmpeg >/dev/null || { echo "FEHLER: ffmpeg fehlt. Installieren mit: brew install ffmpeg" >&2; exit 1; }
[[ ${#FILES[@]} -gt 0 ]] || { echo "Aufruf: scripts/video-shrink.sh [Optionen] video.mp4 … (siehe --help)" >&2; exit 2; }

size_mb() { awk -v b="$(wc -c < "$1")" 'BEGIN { printf "%.1f", b / 1048576 }'; }

for IN in "${FILES[@]}"; do
    [[ -f "$IN" ]] || { echo "FEHLER: $IN nicht gefunden." >&2; continue; }
    OUT="${IN%.*}-klein.mp4"
    ARGS=(-hide_banner -loglevel error -stats -y)
    [[ -n "$FROM" ]] && ARGS+=(-ss "$FROM")
    [[ -n "$TO" ]] && ARGS+=(-to "$TO")
    ARGS+=(-i "$IN"
        # nur verkleinern, nie vergrößern; Breite gerade halten (H.264 verlangt das)
        -vf "scale=-2:'min($HEIGHT,ih)',fps=$FPS"
        -c:v libx264 -preset slow -crf "$CRF" -profile:v high -pix_fmt yuv420p
        -movflags +faststart)
    if [[ $AUDIO -eq 1 ]]; then
        ARGS+=(-c:a aac -b:a 96k -ac 2)
    else
        ARGS+=(-an)
    fi
    echo "==> $IN ($(size_mb "$IN") MB)"
    ffmpeg "${ARGS[@]}" "$OUT"
    MB="$(size_mb "$OUT")"
    echo "    → $OUT ($MB MB)"
    if awk -v m="$MB" -v l="$LIMIT_MB" 'BEGIN { exit !(m > l) }'; then
        echo "    Hinweis: größer als $LIMIT_MB MB. Versuch --hoehe 720, --qualitaet 28 oder einen kürzeren Ausschnitt (--von/--bis)."
    fi
done
