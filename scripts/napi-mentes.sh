#!/bin/bash
# =====================================================================================================================
# NAPI ADATBÁZIS-MENTÉS (PROMPT-22, 2026-11-23) — a cPanel Cron Jobs futtatja, naponta egyszer.
#
#   /bin/bash /home/forgatag/public_html/forgatag2027/scripts/napi-mentes.sh
#
# Mit csinál: az alkalmazás .env-jéből kiolvassa az adatbázis adatait, teljes mentést készít (mysqldump), gzip-pel
# tömöríti, és CSAK AKKOR nevezi át „kész” mentéssé, ha:
#   1. a mysqldump sikerrel lépett ki (pipefail — a 2026-os NAS-mentésnél a gzip sikere elfedte a pg_dump hibáját),
#   2. a fájl utolsó sora a „-- Dump completed” zárósor (félbeszakadt mentés nem lehet „kész”),
#   3. a gzip-fájl ép (gzip -t).
# Hiba esetén a félkész fájl törlődik, a hibát kiírja (a cPanel a cron kimenetét levélben küldi — ezért a cron sor
# végére NE írj >/dev/null-t), és 1-gyel lép ki. Sikernél EGY sort ír a mentes.log-ba, és csendben marad.
#
# 🔴 A MENTÉS TITOK (ALLAPOT.md): benne vannak a titkosított titkos beállítások, amelyek az APP_KEY-jel visszafejthetők.
#    Ezért a mentés a public_html-en KÍVÜL, csak a tulajdonos által olvasható mappába kerül (umask 077), és nem a .env
#    mellé. Felhőbe szinkronizált / megosztott helyre letölteni tilos.
#
# Paraméterek (mind elhagyható):  $1 = az alkalmazás mappája   $2 = a mentések mappája
# Környezeti változók:             MEGORZES_NAP (alap: 14) — ennél régebbi mentés törlődik (csak a sikeres mentés után);
#                                  KLIENS_OPCIOK — plusz kliens-kapcsoló (a tárhelyen NEM kell; a helyi Docker újabb kliensének: --skip-ssl).
# =====================================================================================================================
set -euo pipefail
umask 077

APP="${1:-$HOME/public_html/forgatag2027}"
CEL="${2:-$HOME/mentesek/forgatag2027}"
MEGORZES_NAP="${MEGORZES_NAP:-14}"
NAPLO="$CEL/mentes.log"
IDO="$(date +%Y-%m-%d_%H%M%S)"

hiba() {
    echo "MENTÉS HIBA ($IDO): $*" >&2
    mkdir -p "$CEL" 2>/dev/null && echo "$IDO HIBA $*" >> "$NAPLO" 2>/dev/null || true
    exit 1
}

[ -f "$APP/.env" ] || hiba "nincs .env itt: $APP"

# A .env egy kulcsának értéke (idézőjelek nélkül). A jelszó SOHA nem kerül parancssorba (a ps látná) — ideiglenes,
# csak a tulajdonos által olvasható beállításfájlba megy, amit a kilépéskor törlünk.
env_ertek() {
    local sor
    sor="$(grep -E "^$1=" "$APP/.env" | tail -n 1 || true)"
    sor="${sor#*=}"
    sor="${sor%$'\r'}"
    if [[ "$sor" == \"*\" ]]; then sor="${sor:1:${#sor}-2}"; elif [[ "$sor" == \'*\' ]]; then sor="${sor:1:${#sor}-2}"; fi
    printf '%s' "$sor"
}

DB="$(env_ertek DB_DATABASE)"
FELH="$(env_ertek DB_USERNAME)"
JELSZO="$(env_ertek DB_PASSWORD)"
HOST="$(env_ertek DB_HOST)"; HOST="${HOST:-localhost}"
PORT="$(env_ertek DB_PORT)"; PORT="${PORT:-3306}"
[ -n "$DB" ] && [ -n "$FELH" ] || hiba "a .env-ben hiányzik a DB_DATABASE vagy a DB_USERNAME"

DUMP="$(command -v mariadb-dump || command -v mysqldump || true)"
[ -n "$DUMP" ] || hiba "nincs mysqldump / mariadb-dump a szerveren"

mkdir -p "$CEL" || hiba "a mentés mappája nem hozható létre: $CEL"
chmod 700 "$CEL" 2>/dev/null || true

CNF="$(mktemp)"
FELKESZ="$CEL/.folyamatban-$IDO.sql.gz"
trap 'rm -f "$CNF" "$FELKESZ"' EXIT
JELSZO_ESC="${JELSZO//\\/\\\\}"; JELSZO_ESC="${JELSZO_ESC//\"/\\\"}"
printf '[client]\nuser="%s"\npassword="%s"\nhost="%s"\nport=%s\n' "$FELH" "$JELSZO_ESC" "$HOST" "$PORT" > "$CNF"

# --single-transaction: következetes pillanatkép zárolás nélkül (InnoDB) · --no-tablespaces: cPanel-felhasználónak nincs PROCESS joga.
if ! "$DUMP" --defaults-extra-file="$CNF" ${KLIENS_OPCIOK:-} --single-transaction --quick --routines --triggers --hex-blob \
        --default-character-set=utf8mb4 --no-tablespaces "$DB" | gzip -9 > "$FELKESZ"; then
    hiba "a mysqldump vagy a gzip hibával állt le (a félkész fájl törölve)"
fi

gzip -t "$FELKESZ" 2>/dev/null || hiba "a tömörített fájl sérült"
ZARO="$(gzip -dc "$FELKESZ" | tail -n 1)"
[[ "$ZARO" == "-- Dump completed"* ]] || hiba "a mentés nem ért a végére (nincs „-- Dump completed” zárósor)"

KESZ="$CEL/forgatag-$IDO.sql.gz"
mv "$FELKESZ" "$KESZ"
MERET="$(du -h "$KESZ" | cut -f1)"
TABLAK="$(gzip -dc "$KESZ" | grep -c '^CREATE TABLE' || true)"

# A régi mentések törlése CSAK sikeres mentés után (egy hibás napon ne fogyjon el a régi, jó mentés).
find "$CEL" -maxdepth 1 -name 'forgatag-*.sql.gz' -type f -mtime +"$MEGORZES_NAP" -delete

echo "$IDO OK $(basename "$KESZ") $MERET, $TABLAK tábla" >> "$NAPLO"
