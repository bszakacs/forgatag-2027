# Élesítés előtti átvizsgálás (PROMPT-22) — 2026-11-23

> Nincs új funkció. Ez a lap azt rögzíti, **pontosan mit próbáltam ki, mi lett az eredménye**, mit javítottam,
> és mi marad nyitva. Ahol nem mértem valamit, azt kiírom.

## Röviden

- **Adatszivárgást, kívülről elérhető személyes adatot NEM találtam.** A kiskorúak dokumentumai és a jóvá nem hagyott
  fotók kijelentkezve sehonnan nem érhetők el (helyben és élesben is próbálva).
- **3 hibát találtam és javítottam** (helyben, tesztelve; élesben még NINCS kint — telepítés kell):
  1. a jóvá nem hagyott fotó **a böngészőben maradt** — kilépés után a következő belépő ugyanazon a gépen egy órán át látta;
  2. a zárt tárnak volt egy **általános `/storage/…` útvonala** (aláírással védve, de fölösleges kapu);
  3. az alkalmazás a **`forgatag.ro/forgatag2027/public/`** címen is elindulna (ma 500-at ad, mert a fődomain PHP-ja régebbi).
- **A napi mentés: a szkript kész, és a visszatöltés helyben bizonyítottan működik** (a visszatöltött adatbázis tartalma
  táblánként betűre egyezik). **A tárhelyen még nincs beállítva** — ez a tulajdonos 3 lépése (lent), utána egy éles visszatöltés-próba.

---

## Hogyan mértem

- **Szerepkörönként, böngészőből (beépített böngésző), HELYBEN** — a fejlesztőgép Docker-környezetében, ugyanazzal a kóddal,
  mint ami élesben fut. Minden szerepkörhöz külön próbafiók (`atv-…@forgatag.test`, csak a helyi adatbázisban), belépés a valódi
  belépőlapon, utána a böngészőben **közvetlen címek begépelve** (fetch, a munkamenettel), plusz a **globális kereső** a felületen.
  Idegen rekordok: egy NEM a kategóriagazdáé (koncertforgatag) programmal (id 3, a fotója a zárt tárban), egy önkéntes-jelentkezés
  **14 éves** próba-jelentkezővel és két dokumentummal (id 2), egy olimpia-csapat (id 5).
  A próbafiókok és -rekordok forrása: `storage/app/atvizsgalas/fixture.php` (gitignore-olt; a helyi jelszó ugyanott, `fiokok.txt`).
- **Élesben (proba.forgatag.ro és forgatag.ro), KIJELENTKEZVE**, csak olvasó kérésekkel (curl).
- **Miért nem élesben a szerepkörök:** élesben nincsenek próbafiókok minden szerepkörhöz, fiókot létrehozni és jelszót gépelni
  ott nem az én dolgom. A kód ugyanaz; a kategóriagazda élesben 2026-10-21-én már mérve volt. **Élesítés előtt egy kör valódi
  fiókokkal javasolt** (lent, „Nyitva”).
- A „403” azt jelenti: a lap tiltja; „404”: a rekord létezését sem árulja el; „302”: belépésre visz.

## 1. Sor-szintű jog — szerepkör × felület

**Kipróbált címek mindegyik szerepkörrel (36 db):** nyitólap · programlista · idegen és saját program lapja · idegen program
fotója · hírek (lista, szerkesztés, új) · menü · aloldalak (lista, szerkesztés) · galériák · támogatók · kézművesek · médiatár
(lista, szerkesztés, feltöltés) · térkép-szerkesztő · olimpia (lista, lap, szerkesztés) · önkéntesek (lista, lap, szerkesztés)
· **a két önkéntes-dokumentum** · Beállítások · admin-felhasználók · programgazdák · Arculat + a három téma-végpont.

| Szerepkör | Amit ELÉR (200) | Minden más | Globális kereső | Megjegyzés |
|---|---|---|---|---|
| **Kategóriagazda** (koncertforgatag) | nyitólap, programlista (csak a saját: „Esti koncert…”), saját program + fotója | **idegen program lapja 404, fotója 404**, önkéntes-dokumentum 404, a többi 403 | „várban” → csak a saját program (az idegen „Borkóstoló a várban” nincs) | menüben: Vezérlőpult, Programok |
| **Fordító** | nyitólap, programok (minden program, a fotó is) | önkéntes-dokumentum 404, a többi 403 | csak programok | a szerepköre szerint minden programot lát |
| **Arculat-szerkesztő** | Arculat + téma-végpontok | nyitólap → átirányít az Arculatra; **program fotója 404**, önkéntes-dokumentum 404, a többi 403 | nincs kereső | itt bukott ki az 1. hiba (lent) |
| **Csak-olvasó** | nyitólap, programok (minden, fotó is) | önkéntes-dokumentum 404, a többi 403 | csak programok | |
| **Olimpia-koordinátor** | olimpia (lista, lap, szerkesztés) | **program fotója 404**, önkéntes-dokumentum 404, a többi 403 | „ATV” → csak az olimpia-csapat; „várban” → nincs találat | |
| **Önkéntes-koordinátor** | önkéntesek (lista, lap, szerkesztés) + **a két dokumentum** (`no-store`) | program fotója 404, a többi 403 | nincs kereső | az egészségügyi adat csak itt látszik |
| **Programkoordinátor** | programok, tartalom, médiatár, térkép, olimpia, Beállítások, programgazdák | **önkéntesek 403, dokumentumok 404**, admin-felhasználók 403, Arculat 403 | „ATV Próba” → csak az olimpia-csapat (a 14 éves önkéntes NEM) | olimpia: a szerepköre szerint igen |
| **Programgazda** (beküldői fiók) | saját beküldései | **másik programgazda programjának javító lapja 404, fotója 404, módosítása 403**; `/admin` → belépésre visz | — | két programgazdával próbálva |

**Felületek, amelyek nem léteznek, ezért nem lehetett mérni:** kapcsolat-kezelő (relation manager) — egyik admin-lapon sincs;
**export, import — nincs** (kódban keresve: egyetlen `ExportAction`/`ImportAction` sincs). Amikor bármelyik megépül, kategóriagazda-
fiókkal végig kell próbálni (4. adósság).

**A Livewire-szintű trükközés** (pl. egy idegen rekord azonosítójának becserélése a lap állapotában) böngészőből nem lett
kipróbálva; ezt a `SorSzintuJogTest` (`test_6_livewire_rekord_csere_sem_nyit_ki`) őrzi.

## 2. Személyes adat

**Kijelentkezve, helyben** (a próba-jelentkező valódi fájlneveivel):

| Cím | Eredmény |
|---|---|
| `/admin/onkentes-dokumentum/2/szuloi` (és `/motivacios`) | 302 → belépés |
| `/storage/onkentesek/2027/<a valódi fájlnév>.pdf` | 403 (aláírás nélkül) → **a javítás után 404** (az útvonal megszűnt) |
| `/storage/app/private/onkentesek/2027/<fájlnév>` · `/../storage/app/private/…` | 403 · 400 |
| `/admin/programok/4/foto` (jóváhagyásra váró program fotója) | 302 → belépés |
| `/bekuldes/program/4/foto` | 302 → belépés |
| `/curator/bekuldesek/<fájlnév>` (képszerver) | 403 (aláírás kell, és csak médiatár-képet ad ki) |
| a jóváhagyásra váró program: `/program/<slug>`, `.ics`, `?program=<slug>` | 404 · 404 · 302 a tiszta keresőre |
| ugyanez a kedvencek-végponton: `/kedvencek/kartyak?p=4`, `/kedvencek/naptar.ics?p=4` | 200, de **a program nincs benne** (csak közzétett jön) |

**Kijelentkezve, ÉLESBEN** (proba.forgatag.ro és a fődomain felől):

| Cím | Eredmény |
|---|---|
| `proba…/.env` · `/.git/config` · `/vendor/autoload.php` · `/composer.json` · `/storage/logs/laravel.log` | 403 · 403 · 404 · 404 · 404 |
| `proba…/storage/onkentesek/2027/x.pdf` · `/storage/bekuldesek/x.jpg` | 404 · 404 |
| `proba…/admin/onkentes-dokumentum/1/szuloi` · `/admin/programok/1/foto` | 302 → belépés · 302 → belépés |
| `proba…/mediatar/` · `/arculat/` (mappalista) | 403 · 403 |
| `forgatag.ro/forgatag2027/` + `.env`, `.git/HEAD`, `vendor/…`, `storage/app/private/`, `storage/app/private/onkentesek/`, `storage/logs/laravel.log`, `database/import/…`, `storage/app/import-2026/jelentes.json` | **mind 403** |
| `forgatag.ro/forgatag2027/public/index.php` | **500** („Composer … PHP >= 8.4.1”) — lásd a 3. javítást |

**Ki fér hozzá az önkéntes-jelentkezésekhez:** CSAK a szuperadmin és az önkéntes-koordinátor (mérve fent; a programkoordinátor
sem). A fordító és a csak-olvasó a jóváhagyásra váró programok fotóját látja — ez a szerepkörük leírása szerint szándékos
(„minden programot lát”); konzervatívan így hagytam.

## 3. Titkok

- **A titkos beállítás nem olvasható vissza:** helyben beállítottam egy ÁL-kulcsot (`sk-ant-ATV…`), szuperadminként megnyitottam
  a Beállításokat: a lap kiírja, hogy be van állítva, de **a kulcs egyetlen darabja sincs a lap HTML-jében és a Livewire-állapotban**
  (a nyitólapon sem). Utána töröltem. Hogy a koordinátor a blokkot nem látja és nem állíthatja, azt a `TitkokTest` őrzi
  (böngészőből a koordinátorral beállított kulcs mellett nem néztem).
- **`.env`, `vendor/`, `.git` a webről:** élesben 403/404 (fent, a fődomain felől is).
- **A tárolóban nincs jelszó, kulcs, token:** a jelenlegi fájlokban ÉS a teljes git-előzményben keresve (API-kulcs-, AWS-, GitHub-,
  privátkulcs-, `APP_KEY`- és `…_PASSWORD=` mintákra): találat csak a `TitkokTest` álkulcsa és egy `MAIL_PASSWORD=null`. A
  `docker-compose.yml` a helyi Docker saját jelszavát tartalmazza — ez csak a fejlesztőgépen él, élesben nem használt.
  ⚠ A `.claude/` mappa nincs a tárolóban — ne is kerüljön bele.

## 4. Napi adatbázis-mentés

**Új fájlok:** `scripts/napi-mentes.sh` (a mentés) és `scripts/mentes-visszatoltes-proba.sh` (a visszatöltés-próba).
A mentés **csak akkor „kész”**, ha (1) a mysqldump sikerrel lépett ki (a 2026-os hibát — a gzip sikere elfedte a dump hibáját —
a `pipefail` zárja ki), (2) az utolsó sor a `-- Dump completed` zárósor, (3) a gzip-fájl ép. Egyébként a félkész fájl törlődik,
a hiba a kimenetre és a `mentes.log`-ba kerül, a kilépési kód 1. A mentés a `public_html`-en KÍVÜL, csak a tulajdonos által
olvasható mappába kerül (`~/mentesek/forgatag2027`, 700/600), 14 napig marad. A jelszó nem kerül parancssorba.

**Helyben mérve (MariaDB 10.6.27, a tárhellyel azonos):**

| Próba | Eredmény |
|---|---|
| mentés | 0 mp, 264 kB, 42 tábla, zárósor: `-- Dump completed on 2026-11-23 13:20:42` |
| **visszatöltés egy üres próba-adatbázisba** | 1 mp; **42 tábla, 4251 sor — minden tábla sorszáma egyezik** |
| **tartalmi egyezés** (`CHECKSUM TABLE … EXTENDED`, mind a 42 tábla) | élő = visszatöltött (`b9b6de94…`), **betűre egyezik**; benne a 243 program és a próba-önkéntes |
| **csendben félbeszakadó mentés** (a 2026-os eset: a dump 50 kB után megszakad, de 0-val lép ki) | **elkapta:** „a mentés nem ért a végére”, kód 1, félkész fájl nem maradt |
| hibás kapcsolat (a helyi kliens SSL-t követelt) | **elkapta:** „a mysqldump … hibával állt le”, kód 1, félkész fájl nem maradt |
| visszatöltés az ÉLŐ adatbázis nevére · nem üres próba-adatbázisba | mindkettő **megáll** („MEGÁLLOK: …”), kód 1 |
| a „legutobbi” mentés visszatöltése az alapértelmezett mappából | rendben, 42 tábla egyezik |

### A tulajdonos teendője (cPanel, Terminál nélkül)

1. **Telepítés** (Update from Remote → Deploy) — a két szkript ezzel kerül fel.
2. **cPanel → Cron Jobs:**
   - fent a **„Cron Email”** mezőbe a saját e-mail-címed → *Update Email* (a hibát ez jelzi; siker esetén nem jön levél);
   - új feladat, **naponta 03:30** (Minute `30`, Hour `3`, a többi `*`), parancs — a végére NE írj `>/dev/null`-t:
     ```
     /bin/bash /home/forgatag/public_html/forgatag2027/scripts/napi-mentes.sh
     ```
3. **Az első éles visszatöltés-próba** (egyszer, a beállítás utáni napon):
   - cPanel → **MySQL Databases** → új adatbázis: `mentesproba` (a cPanel `forgatag_mentesproba`-nak nevezi) → lent az
     alkalmazás adatbázis-felhasználóját hozzáadni, **ALL PRIVILEGES**;
   - cPanel → Cron Jobs → egy **egyszeri** feladat a következő percre (pl. most 14:07 → Minute `8`, Hour `14`):
     ```
     /bin/bash /home/forgatag/public_html/forgatag2027/scripts/mentes-visszatoltes-proba.sh legutobbi forgatag_mentesproba > /home/forgatag/mentesek/visszatoltes-proba.txt 2>&1
     ```
   - pár perc múlva **File Manager** → `mentesek/visszatoltes-proba.txt`: a végén **„VISSZATÖLTÉS RENDBEN: … minden tábla
     sorszáma egyezik”** kell álljon. Küldd el nekem a fájl tartalmát;
   - utána a **cron-feladatot töröld**, és a `forgatag_mentesproba` adatbázist is (MySQL Databases → Delete).
4. **Hetente egyszer** a legfrissebb mentést (`mentesek/forgatag2027/forgatag-….sql.gz`) töltsd le a NAS-ra vagy a gépedre —
   **NEM felhőbe szinkronizált mappába** (a mentés titok: benne vannak a titkosított kulcsok). A tárhelyen lévő mentés a tárhely
   kiesése ellen nem véd.

## 5. Az adósságlista (ALLAPOT.md, 9 tétel)

| # | Tétel | Állapot |
|---|---|---|
| 1 | ideiglenes `tema.css` | törlesztve (2026-10-21) |
| 2 | világos/sötét váltó a beküldő űrlapon | törlesztve (2026-10-21) |
| 3 | a koordinátor nem látja a fotót egy új felületen | **átnézve:** a program lapján a koordinátor látja (mérve), az önkéntes-dokumentumokat az önkéntes-koordinátor (mérve). Új felület nem hozott fotót. **Marad** mint szabály új felületekre. |
| 4 | export, import, helyszín-lap | **még nem létezik** (keresve). Marad: amikor megépül, kategóriagazdával végigpróbálni. **Közben feltűnt:** a CLAUDE.md szerint a helyszínek és a kategóriák saját menüpontot kapnak, de **ma nincs admin-lapjuk** (helyszínt csak a térkép-szerkesztő ír; új kategória/helyszín csak a kezdőlistából jön) — lásd „Nyitva”. *(2026-11-23, PROMPT-23: a helyszín- és a kategória-lap megépült, kategóriagazdával is végigpróbálva — 403. Az export/import továbbra sincs.)* |
| 5 | megszűnt kategória-slug az extra mezőkben | törlesztve (2026-10-28) |
| 6 | a téma fájljai külön tárban | törlesztve (2026-10-22) |
| 7 | az admin témáját kézzel kell fordítani | **ellenőrizve:** újrafordítva (`npm run admin-tema`) a tárolóbeli fájl **betűre azonos** — naprakész. A szabály marad (szerkezeti: a szerveren nincs Node). |
| 8 | a Curator három átvett részlete | **marad**, a Curator következő frissítésekor összevetendő (most nincs frissítés). |
| 9 | beégetett szövegek a lapokon | törlesztve (2026-11-15, minden megépült lapon) |

## 6. Teljesítmény — élesben (proba.forgatag.ro, 2026-11-23, háromszor mérve, tömörítve)

| Kérés | Teljes lap | htmx-csere (szűrés) |
|---|---|---|
| `/programok` (kezdőnap) | 0,61–0,84 s | 0,45–0,50 s |
| egy nap (`?nap=2027-08-27`) | 0,55–0,64 s | 0,54–0,59 s |
| egy nap, este | 0,57–0,60 s | 0,46–0,53 s |
| keresőszó (`?q=koncert`) | 0,49–0,58 s | 0,49–0,50 s |
| **minden nap** (a legnagyobb lista) | **0,78–0,85 s** (131 kB) | 0,73–0,75 s |
| minden nap, románul | 0,78–0,87 s | 0,73–0,88 s |
| minden nap + egy kategória | 0,56–0,58 s | 0,46–0,57 s |
| `/kedvencek` · kezdőlap | 0,43–0,48 s · 0,48–0,49 s | — |

**Egyidejű terhelés („minden nap”):** 5 párhuzamos kérés → átlag 0,87 s; **10 párhuzamos → átlag 1,27 s, leglassabb 1,36 s**, mind 200.
**Összevetés:** 2026-11-01-jén egy nap 0,48–0,66 s, minden nap 0,68 s volt — a kedvencek és a dekor óta a „minden nap” ~0,1 s-mal lassabb,
egy napra nem változott érdemben. Egy látogatónak ez rendben van. **A kockázat a csúcsterhelés** (lent).

## Mit javítottam menet közben

1. **A jóvá nem hagyott fotó a böngészőben maradt.** A fotót a szerver `private, max-age=3600` fejléccel küldte → a böngésző egy órán
   át megőrizte. **Mérve:** fordítóként megnyitottam az idegen program fotóját, kiléptem, arculat-szerkesztőként beléptem → a böngésző
   **200-at adott a tárolt példányból**, miközben a szerver ugyanerre 404-et mond. Közös irodai gépen ez valódi szivárgás.
   **Javítás:** `no-store` az admin-fotón (nagy és kicsi) és a beküldő saját fotóján (`ProgramFotoController`, `UrlapController`).
   **Visszamérve:** ugyanez a sor most **404** az arculat-szerkesztőnek. Teszt őrzi (`SorSzintuJogTest`).
2. **A zárt tár általános `/storage/…` útvonala megszűnt** (`config/filesystems.php`: `serve => false`). Aláírással védve volt, és
   semmi nem használta — fölösleges kapu a kiskorúak dokumentumai előtt. **Visszamérve:** 404. Teszt őrzi (az `OlimpiaOnkentesTest`
   elvárása 403 → 404).
3. **Második bejárat a fődomain felől** (`forgatag.ro/forgatag2027/public/`). Ma a fődomain régebbi PHP-ja miatt 500-at ad (a hibalap a
   PHP-verzió-igényt elárulja), de egy fődomain-PHP-frissítés után az alkalmazás — az admin-belépéssel együtt — ott is elindulna.
   **Javítás:** `public/.htaccess`: a `/forgatag2027` kezdetű cím tiltva (a cPanel-blokkhoz nem nyúltam). **Helyben mérve:**
   `/forgatag2027/…` 403, a lapok 200. ⚠ **Élesben a telepítés után mérendő** (`forgatag.ro/forgatag2027/public/index.php` → 403).

**271 teszt zöld** (új: `test_zart_tar_nincs_altalanos_storage_utvonalon`; két teszt kiegészítve a `no-store` ellenőrzésével).

## Mi marad nyitva — és mi a kockázata

| # | Mi | Kockázat | Mikor / ki |
|---|---|---|---|
| 1 | **A napi mentés a tárhelyen még NINCS beállítva**, és élesben még nem volt visszatöltés | adatvesztés a beküldések megnyitása után | **most**, a tulajdonos 4. pontja szerint (CLAUDE.md: áprilisig kötelező) |
| 2 | **A mentés hibáját csak a cron-levél jelzi** — az adminban nincs jelzés („a legutóbbi mentés X napos”) | ha a cron-levél spambe megy, a hiba néma | új funkció lenne (nyitólapi figyelmeztetés) → a tulajdonos dönt; addig: hetente nézz rá a `mentes.log`-ra |
| 3 | **A mentés ugyanazon a tárhelyen van**, mint az alkalmazás | a tárhely kiesése ellen nem véd | heti letöltés (tulajdonos, 4/4) |
| 4 | **A 3 javítás nincs kint** | élesben a fotó-gyorsítótár hibája él | a következő telepítéssel; utána az élő visszamérés (forgatag2027/public → 403) |
| 5 | **Csúcsterhelés:** 10 egyidejű kérésnél 1,3 s; a fesztivál esti csúcsán ennél sokkal több lehet, és a tárhely egyidejű-folyamat korlátja (cPanel „Entry Processes”) nem ismert | lassulás, szélsőséges esetben 508-as hiba a legterheltebb lapon | élesítés előtt: a cPanel „Resource Usage” lapján a korlát megnézése; ha szűk, gyorsítótár a publikus lapokra (új funkció — külön kör) |
| 6 | **A szerepkörök élesben nincsenek böngészőből végigpróbálva** (csak helyben; élesben a kategóriagazda 2026-10-21-én) | ugyanaz a kód, a kockázat kicsi — de a szerveri beállítás eltérhet | élesítés előtt egy kör valódi fiókokkal (a tulajdonos belépéseivel) |
| 7 | ~~**Helyszíneknek és kategóriáknak nincs admin-lapja**~~ — **LEZÁRVA (PROMPT-23, 2026-11-23):** Tartalom → **Helyszínek** (saját fa-szerkesztő, húzás + nyilak, átnéző szűrők) és Tartalom → **Kategóriák** (törlés előtt kiírja, hány program marad kategória nélkül; jelzi az extra mezőket). Minden szerepkörrel böngészőből végigpróbálva, a közvetlen címet is begépelve: szuperadmin + koordinátor 200, a többi hat 403 (a kategóriagazda is). | — | élesben a telepítés után megnézendő (ALLAPOT.md „MOST folyik”) |
| 8 | Fordító és csak-olvasó látja a jóváhagyásra váró fotókat | szándékos (a szerepkör „mindent lát”) | ha nem kell, szólj |

**Helyi próbaanyag** (csak a fejlesztőgép Docker-adatbázisában, élesben NINCS): 8 `atv-…@forgatag.test` admin-fiók (minden szerepkör), 2 programgazda,
1 önkéntes- és 1 olimpia-próbarekord, egy próbafotó a zárt tárban. Az élő adatbázishoz és tesztadathoz nem nyúltam.
