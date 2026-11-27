#!/bin/bash
# =====================================================================================================================
# VISSZATÖLTÉS-PRÓBA (PROMPT-22, 2026-11-23) — bizonyítja, hogy egy napi mentésből TÉNYLEG visszaáll az adatbázis.
# A 2026-os NAS-mentés be volt állítva, de sosem töltötték vissza — és használhatatlan volt. Ezért ez a próba kötelező
# (egyszer a beállítás után, utána negyedévente).
#
#   /bin/bash scripts/mentes-visszatoltes-proba.sh <mentés.sql.gz | legutobbi> <PRÓBA-adatbázis neve> [alkalmazás mappája]
#
# „legutobbi” = a ~/mentesek/forgatag2027 legfrissebb mentése (a tárhelyen nincs Terminál: egyszeri cron-feladatként
# fut, a kimenetet fájlba írva — lásd ATVIZSGALAS.md, „Napi mentés”).
#
# A mentést egy KÜLÖN, ÜRES próba-adatbázisba tölti (a cPanel „MySQL Databases” lapján kell létrehozni, és az
# alkalmazás adatbázis-felhasználóját hozzáadni, minden joggal). Utána táblánként összeveti a sorok számát az ÉLŐ
# adatbázissal, és kiírja az eredményt. Az élő adatbázishoz CSAK olvasva nyúl.
#
# Védelmek: az élő adatbázis nevére nem tölt (megáll) · nem üres próba-adatbázisba nem tölt (megáll) · hibánál 1-gyel lép ki.
# Eltérés csak akkor lehet, ha a mentés óta valaki írt az élő adatbázisba (pl. új beküldés) — a kimenet táblánként mutatja.
# =====================================================================================================================
set -euo pipefail
umask 077

MENTES="${1:?Add meg a mentésfájlt (…/forgatag-ÉÉÉÉ-HH-NN_….sql.gz)}"
PROBA_DB="${2:?Add meg a PRÓBA-adatbázis nevét}"
APP="${3:-$HOME/public_html/forgatag2027}"

if [ "$MENTES" = "legutobbi" ]; then
    MENTES="$(ls -1t "$HOME"/mentesek/forgatag2027/forgatag-*.sql.gz 2>/dev/null | head -n 1 || true)"
    [ -n "$MENTES" ] || { echo "Nincs még mentés a $HOME/mentesek/forgatag2027 mappában." >&2; exit 1; }
fi
[ -f "$MENTES" ] || { echo "Nincs ilyen mentésfájl: $MENTES" >&2; exit 1; }
[ -f "$APP/.env" ] || { echo "Nincs .env itt: $APP" >&2; exit 1; }

env_ertek() {
    local sor
    sor="$(grep -E "^$1=" "$APP/.env" | tail -n 1 || true)"
    sor="${sor#*=}"
    sor="${sor%$'\r'}"
    if [[ "$sor" == \"*\" ]]; then sor="${sor:1:${#sor}-2}"; elif [[ "$sor" == \'*\' ]]; then sor="${sor:1:${#sor}-2}"; fi
    printf '%s' "$sor"
}
ELO_DB="$(env_ertek DB_DATABASE)"
FELH="$(env_ertek DB_USERNAME)"
JELSZO="$(env_ertek DB_PASSWORD)"
HOST="$(env_ertek DB_HOST)"; HOST="${HOST:-localhost}"
PORT="$(env_ertek DB_PORT)"; PORT="${PORT:-3306}"

[ "$PROBA_DB" != "$ELO_DB" ] || { echo "MEGÁLLOK: a próba-adatbázis neve az ÉLŐ adatbázisé ($ELO_DB). Ide nem töltök vissza." >&2; exit 1; }

KLIENS="$(command -v mariadb || command -v mysql || true)"
[ -n "$KLIENS" ] || { echo "Nincs mysql / mariadb kliens a szerveren" >&2; exit 1; }

CNF="$(mktemp)"; trap 'rm -f "$CNF"' EXIT
JELSZO_ESC="${JELSZO//\\/\\\\}"; JELSZO_ESC="${JELSZO_ESC//\"/\\\"}"
printf '[client]\nuser="%s"\npassword="%s"\nhost="%s"\nport=%s\n' "$FELH" "$JELSZO_ESC" "$HOST" "$PORT" > "$CNF"
sql() { "$KLIENS" --defaults-extra-file="$CNF" ${KLIENS_OPCIOK:-} --batch --skip-column-names "$@"; }

MEGLEVO="$(sql -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${PROBA_DB}'")" \
    || { echo "A próba-adatbázis ($PROBA_DB) nem érhető el — létrehoztad, és hozzáadtad a(z) $FELH felhasználót?" >&2; exit 1; }
[ "$MEGLEVO" = "0" ] || { echo "MEGÁLLOK: a próba-adatbázis nem üres ($MEGLEVO tábla). Üres adatbázisba töltök csak." >&2; exit 1; }

echo "Visszatöltés: $(basename "$MENTES") → $PROBA_DB …"
KEZD=$(date +%s)
gzip -dc "$MENTES" | sql "$PROBA_DB"
echo "Kész ($(( $(date +%s) - KEZD )) mp). Összevetés az élő adatbázissal ($ELO_DB), táblánként, pontos sorszámmal:"

ELTER=0; OSSZES=0; TABLA=0
while read -r t; do
    a="$(sql -e "SELECT COUNT(*) FROM \`${ELO_DB}\`.\`${t}\`")"
    b="$(sql -e "SELECT COUNT(*) FROM \`${PROBA_DB}\`.\`${t}\`" 2>/dev/null || echo HIÁNYZIK)"
    TABLA=$((TABLA + 1)); OSSZES=$((OSSZES + a))
    if [ "$a" != "$b" ]; then ELTER=$((ELTER + 1)); printf '  ELTÉR  %-40s élő=%s  visszatöltött=%s\n' "$t" "$a" "$b"; fi
done < <(sql -e "SELECT table_name FROM information_schema.tables WHERE table_schema='${ELO_DB}' AND table_type='BASE TABLE' ORDER BY table_name")

if [ "$ELTER" = "0" ]; then
    echo "VISSZATÖLTÉS RENDBEN: $TABLA tábla, $OSSZES sor — minden tábla sorszáma egyezik az élővel."
else
    echo "FIGYELEM: $ELTER tábla eltér (a $TABLA-ból). Ha a mentés óta írtak az élő adatbázisba, ez várható — különben HIBA." >&2
    exit 1
fi
