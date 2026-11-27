# Vásárhelyi Forgatag 2027 — Forgatag OS v2

> ## 📍 ELŐSZÖR AZ `ALLAPOT.md`-T OLVASD EL
> Abban van, hol tartunk, mi készült el, mi a következő lépés, és mik a nyitott pontok.
> **Ez a fájl a szabályokat tartalmazza, az `ALLAPOT.md` az állapotot.** Ne a mappát analizáld
> végig — ebből a két fájlból kiderül minden, és onnan tudod, melyik további dokumentum kell.
>
> 🔴 **Minden kör VÉGÉN frissítsd az `ALLAPOT.md`-t.** Ez nem opcionális. A 2026-os `HANDOFF.md`
> azért vált használhatatlanná, mert senki nem frissítette, és a végén rossz irányba küldte
> volna a munkát.

Fesztivál-operációs rendszer a Vásárhelyi Forgataghoz (magyar közösségi fesztivál,
Marosvásárhely/Târgu Mureș). **A felhasználó (Portik) magyarul dolgozik és nem fejlesztő** —
magyarázz laikusbarátan, tömören, magyarul. Döntéskérő dokumentumot ne írj: ahol részletkérdés
merül fel, döntsd el a legkonzervatívabb irányba, csináld meg, és egy sorban írd le, mit döntöttél.
**Kivétel: a publikus oldal 2026-os kinézetétől és viselkedésétől eltérni NEM részletkérdés — lásd 2/e.**

> **Ez egy ÚJ projekt.** A 2026-os rendszer a `../forgatag-os` mappában él, **befagyasztva**.
> Onnan csak olvass, és csak azt, amit ez a dokumentum felsorol. Oda **ne írj**.

---

## 1. Kanonikus tények (SOHA nem kitalált adat)

- **Fesztivál: 2027. augusztus 25–29.** (szerda–vasárnap). Szervezői adat, soha nem beégetve.
  **A fesztiválnapok az adatbázisban élnek és az adminban szerkeszthetők** — a feliratokat a
  rendszer számolja a dátumból. Az előkészítő napok számát a szervezők adják meg.
- **A fesztivál román neve: `Vâltoarea Mureșeană`.** Rövid alak: `Vâltoarea`.
  **Ragozás:** alanyeset `Vâltoarea Mureșeană` · elöljárószó után `Vâltoare` (*la Vâltoare*,
  *în Vâltoare*) · birtokos `Vâltorii Mureșene`. **A `Vâltoarei` alak MINDIG hibás.**
  **Csapda:** az `Ebforgatag` önálló programnév, tartalmazza a „forgatag" szót — SOHA nem cserélendő.
  Kötött fordítások egyetlen forrása: `seed/do-not-translate.json`.
- **A román nyelvben nincs `ő` és `ű`** — ha ilyen betű van román szövegben, az bent maradt magyar szó.
  Ez a leggyorsabb hibakereső heurisztika a fordításokra.
- A forgatag.ro-n futó **webshop (WooCommerce) marad**, ahhoz nem nyúlunk.

## 2. Architektúra — eldöntött, ne nyisd újra

**Egyetlen Laravel-alkalmazás a cPanel tárhelyen.** Benne: publikus oldal, admin és az összes
beküldő űrlap, egyetlen MySQL adatbázissal.

| Réteg | Döntés |
|---|---|
| Keretrendszer | **Laravel 13** (PHP 8.4) |
| Admin | **Filament 5** — `/admin`, ebbe olvad a `/tema`, `/szerkeszto`, `/terkep-szerkeszto` |
| Adatbázis | **MySQL a tárhelyen** — ez az egyetlen igazság |
| Publikus sablonok | **Blade** — keretfájl + fejléc- és lábléc-partial |
| Interaktivitás | **htmx** (szűrés, lapozás) + vékony **Alpine** (menü, legördülő) |
| Fejlesztés | **Docker** — PHP és MySQL a tárhellyel AZONOS verzióval |
| Kijuttatás | **cPanel Git Version Control** + `.cpanel.yml` |

**Kizárva (tulajdonosi döntés):** VPS · WordPress · Drupal · PrestaShop · Node a szerveren ·
Directus · Inertia/React/Vue · statikus oldalgenerálás.

**Az átállás terve, az ütemterv és a tárhely adottságai:** `ATALLAS-TERV.md`.
**Indoklás és a 11 megvizsgált alternatíva (archív, csak olvasásra):**
`../forgatag-os/ALTERNATIVAK-VIZSGALAT-2026-09-10.md`.

### Amiért ez a felállás született — a négy orvosolt hiba

1. **Statikus oldal** → minden tartalomváltozás 15–30 perc és fájltömeg-feltöltés volt.
   **Most:** futásidejű kiszolgálás, mentés után azonnal kint.
2. **Két gép (NAS + tárhely)** → a helyi javítás nem jutott ki magától.
   **Most:** minden a tárhelyen; ami nincs feltolva, az nincs kint — nincs harmadik állapot.
3. **Négy admin belépési pont** → visszatérő 401-es hibák.
   **Most:** egy alkalmazás, egy belépés.
4. **Új beküldő aldomain NAS-beállítást igényelt** → **most:** tiszta cPanel-munka, ~15 perc.

## 2/b. A `seed/` fájlok szerepe — KEZDŐ TARTALOM, nem igazságforrás

**Semmilyen szervezői adat nem él fájlban.** A `seed/` fájlok (fesztiválnapok, kategóriák,
helyszínek, szponzorszintek, védett nevek) **egyszer töltődnek be** az adatbázisba a projekt
indulásakor. Onnantól **az adatbázis az igazság**, és minden az adminban szerkeszthető.

**Miért más ez, mint 2026-ban:** akkor három külön program olvasta ugyanazt (Astro build,
beküldő űrlap, séma-eszköz), és a JSON-fájl volt az egyetlen közös pont. Most **egy alkalmazás van
és egy adatbázis** — az indok megszűnt.

**Következmény:** ha egy adat évről évre vagy menet közben változhat, akkor **adatbázisba kerül**,
nem fájlba. Kódban csak az marad, ami a rendszer szerkezete (státuszok, szerepkörnevek, útvonalak).

### DE: az adatbázisban lenni ≠ külön menüpont

⛔ **Az admin menüje szűk és tiszta marad.** Csak az kap saját menüpontot, amit **rendszeresen
szerkesztenek**: programok, hírek, helyszínek, kategóriák, médiatár, támogatók, felhasználók.

**Minden más EGYETLEN „Beállítások" lapra megy.** Ez a lap a fesztivállal kapcsolatos minden
beállítás otthona — nem keletkezik több menüpont, ahogy a rendszer nő.

**A lap felépítése: tematikus blokkokra osztva.** Egy blokk = egy téma, saját címmel, egymás alatt.
Például:

| Blokk | Mi van benne |
|---|---|
| Fesztivál alapadatai | év, kezdő és záró dátum, előkészítő napok száma, nyitónap, a fesztivál neve HU/RO |
| Programbeküldés | nyitva/zárva kapcsoló, a zárt állapot üzenete, határidő (csak nap) |
| Szabadulószoba | saját mezői: időpont-sávok, koordinátor e-mail-címe, nyitva/zárva |
| Értesítések | koordinátorok e-mail-címei témánként (KI kapja). Feladó NINCS itt: az a szerver SMTP-fiókja (.env). Egy funkció = egy cím. |

**Ha egy blokk új funkcióval jön, ide kerül, nem új menüpontba.**

**Amikor már sok lesz a mező, akkor — és csak akkor — vezetünk be füleket** ezen az EGY lapon belül.
Addig egyszerű, egymás alatti blokkok. **Új menüpontot akkor se.**

⚠️ A `/tema` **külön marad**, mert saját szerepköre van (arculat-szerkesztő). Aki a színeket állítja,
az ne tudja lekapcsolni a programbeküldést.

**Konkrétan a fesztiválnapok:** NEM külön gyűjtemény és NEM külön menüpont. A Beállítások lapon
megadott dátumokból a rendszer **számolja** a napokat, és azok határolják be, mely dátumokra lehet
programot beküldeni. A napokhoz nincs mit szerkeszteni — az esemény kap dátumot, és kész.

**Ha új menüpontot akarsz felvenni, előbb kérdezd meg.** Egy zsúfolt admin ugyanolyan hiba, mint
egy hiányzó funkció.

**Rokon dolgok menücsoportba kerülnek, nem külön menüpontokba.** Például a „Felhasználók" csoport
alatt az admin-felhasználók és a programgazdák. Egy csoport két eleme nem két menüpont.
**A csoportok EGY helyen, ikonnal: `App\Enums\NavigationGroup`.** Az oldalsáv asztali nézetben is
ikonokra csukható (`sidebarCollapsibleOnDesktop`), ezért MINDEN csoportnak ikon kell (enélkül becsukva
a csoport felirata eltűnik, az elemei szétszóródnak). Ikonos csoport elemének NEM lehet saját ikonja
(Filament-szabály — becsukva a csoport ikonja egy legördülőt nyit az elemekkel). Új csoport = új eset
a felsorolásban, címkével ÉS ikonnal; az erőforrás `$navigationGroup`-ja erre mutat, nem szövegre.

## 2/c. A téma (`/tema`) — döntések a 2026-os tapasztalat alapján

🔴 **NINCS láthatatlan beépített alapérték.** Amit az oldal használ — logó, fejléc-logó, favicon,
firka-motívumok —, az **valódi, feltöltött fájl** legyen az első perctől, és **látszódjon a
szerkesztőben**.

**Miért:** 2026-ban a téma logó-mezője üres volt, miközben az oldalon végig ott volt a logó, mert a
kódból jött. Ugyanez a firkáknál: a hat hely üres, a kiment motívumok beépítettek. Következmény:
**a szerkesztőből nem lehetett megtudni, mi van valójában kint.** Ez egyszerre sérti az „egy forrás"
és a „néma hiba tilos" szabályt.

**Teendő induláskor:** a 2026-os logót és a beépített firka-motívumokat **rendes feltöltésként**
töltsük be a témába. Onnantól cserélhetők.

**A favicon átvehető** a 2026-os témából — de a tárolt értéke ma **teljes címmel a NAS-ra mutat**
(`https://admin.forgatag.ro/assets/…`), ami a NAS nélkül eltörik. Importkor saját fájllá kell tenni.

**A „Komponensek" szekció KIMARAD** (tulajdonosi döntés, 2026-10-21). Két dolog volt benne, és
gyűjtőfiók maradt: a chat-gomb kapcsolója a chatbot többi beállításához kerül, a „MA" jelvény
háttérszíne pedig a színek közé.

**A „Kategóriacsoportok” szekció és a csoportszínek MEGSZŰNTEK** (tulajdonosi döntés, 2026-10-21).
A csoport-fogalmat már 2026. július 22-én elhagyták (forgatag-os `70c5ca6`); a hét `--grp-*` szín azóta
gazdátlan volt, és betűre egyezett a firka-palettával. Díszítőszín a `--doodle-*` tokenekből jön.
**Csoportokat ne találj ki** — ha valaha kell, a kategóriákhoz kerül, a tulajdonos megadja.

**Világos mód (◐) — CSAK a beküldő űrlapon** (2. adósság, 2026-10-21). A témában a fő színeknek
`light` fele is van — a 2026-os beküldő űrlap tényleges világos palettája (forgatag-os
`submit-api/public/index.html`). A publikus oldal 2026-ban szándékosan sötét-only lett; hogy a 2027-es
publikus oldalon legyen-e váltó, az a publikus váz körének kérdése — kérdezd a tulajdonost.

**A „Mozgás" szekció marad.** Ez szabályozza a kártyák felúszását, a gombok reakciósebességét,
a „MA" jelvény lüktetését és a firkák lebegését, három fokozattal. Valódi haszna, hogy mozgásra
érzékeny látogatóknak levehető.

**Melyik téma-verziót vettük át — ELDÖNTVE (tulajdonosi döntés, 2026-10-21):** a LEGUTOLSÓ
publikáltat (`schema-bot`, 2026-09-02 13:04). Az öt megőrzött verzió mezőnként azonos volt (csak a
`version` számláló változott) — lásd `MENTES-LELTAR.md` 14. Megépítve: lásd a 8. pont „Téma-alap” bekezdését.

## 2/d. Médiatár (tulajdonosi döntés, 2026-10-21)

**Megoldás:** a Filament rácsos médiakezelője (Curator) — WordPress-szerű böngésző, újrafelhasználható
képek, automatikus méretváltozatok. **A saját mezőink** a mi tábláinkban: jogtulajdonos, licenc,
fotós-kredit, fókuszpont. *(Kockázat: közösségi bővítmény. Elviseljük, mert az adat a mi
tábláinkban van — ha a bővítmény elhal, csak a böngésző-felületet kell pótolni.)*

### A licenc kötelezősége — KÉT külön eset

| Honnan jön a kép | Licenc |
|---|---|
| **Publikus beküldő űrlapról** (külsős forrás) | **KÖTELEZŐ mező.** „Ismeretlen" jogállású kép **nem publikálható.** A fotós nevét és a jogi nyilatkozatot az űrlap már ma is kéri. |
| **Adminban feltöltve** (saját forrás) | **Nem kötelező.** A Forgatag csapata vállalja érte a felelősséget; az alapérték saját forrás legyen, és ne álljon az útba. |

### Gyűjtemények — „mappák", de csak vizuálisan

A Curatorban **nincs mappafa**, és nem is kell: a fizikai tárolón ne legyen mappa-rendezés.
Helyette **egy „gyűjtemény" mező + szűrő**, baloldali listával, ami mappák benyomását kelti.

**Alapértelmezés: a gyűjtemény abból jön, HONNAN töltötték fel.** Ha egy képet egy hír vagy egy
program szerkesztőlapjáról töltenek fel, az **magától a „Hírek", illetve „Programok" gyűjteménybe
kerül** — a felhasználónak nem kell semmit csinálnia. Ugyanígy a támogatók, a galériák, az arculat.

**A médiatárba közvetlenül feltöltött kép „Rendezetlen"**, és utólag gyűjteménybe tehető.
Elsőre elég egy többszörös kijelölés + „Áthelyezés gyűjteménybe" művelet; a fogd-és-vidd csak akkor,
ha ez kevésnek bizonyul.

**Előny a valódi mappához képest:** egy kép **több gyűjteménybe is tartozhat.**

*Megjegyzés a mennyiségről:* az 1091 képből a legtöbb nem szabadon álló — 467 galériakép, 112 logó,
241 programborító a saját rekordján keresztül érhető el. A médiatárban böngészendő anyag néhány száz.

*Bónusz:* a Curator tud **képenként elmentett vágásokat**. Ez válasz a „kép csak egyszer vágódik"
szabályra, és részben kiváltja a fókuszpontot.

### Tárolás — szándékosan kétfelé

- **A médiatár nyilvános mappában.** Így nem kell szimbolikus link, amit a cPanel Fájlkezelő nem
  tud létrehozni.
- **A még jóvá nem hagyott beküldött fotó a ZÁRT tárban marad.** Jóváhagyáskor kerül át a médiatárba.
  **Így egy visszautasított program fotója sosem lesz nyilvánosan elérhető.**

### A 2026-os programborítók — „Programok 2026” (tulajdonosi döntés, 2026-10-22)
A 241 borító **NEM** programhoz kötve jön át (a 2026-os programok nem jönnek át, 7. pont), hanem a külön
**„Programok 2026”** gyűjteménybe, eredet-jelöléssel és a jogállás-adataival. Külsős fotók, „minden jog
fenntartva” — a jogot a tavalyi programra adták: **2027-es programhoz NEM rendelhetők** (modell-őr:
`ProgramItem::saving`). Megőrizzük, mert egy visszatérő programgazda kérheti ugyanazt a képet.

**Megépítve: lásd a 8. pont „Médiatár” bekezdését.**

## 2/e. A publikus oldal PONTOSAN olyan, mint a 2026-os (tulajdonosi szabály, 2026-10-30) — KÖTELEZŐ

🔴 **A 2027-es publikus oldal PONTOSAN úgy néz ki és úgy viselkedik, ahogy a 2026-os ma.** Nem hasonlóan, nem
egyszerűsítve, nem korszerűbben: **ugyanúgy.** Ez a technológiára NEM vonatkozik (a kiszolgálás szerveroldali, a szűrés
valódi adatbázis-lekérdezés), de a **látható viselkedésre és a kinézetre igen**.

- **Ha egy funkcióhoz hiányzik egy adatmező, a MEZŐT kell felvenni, nem a funkciót elhagyni.**
- **Ha mégis ki akarsz hagyni valamit, ELŐBB KÉRDEZD MEG.** Az „egyszerűbb így” nem indok. (A „döntsd el konzervatívan”
  munkamód erre NEM vonatkozik: a 2026-os viselkedéstől eltérni nem részletkérdés.)
- A 2026-os viselkedés forrása a befagyasztott kód (`../forgatag-os/frontend/src/`, csak olvasásra) — építés előtt ott kell
  megnézni, mit csinált pontosan (a kezdőállapotot, a gombok kapcsolását, az üres állapotok szövegét is).
- 🔴 **NE ÉRTELMEZD — EMELD ÁT** (tulajdonosi szabály, 2026-10-30): a lap **jelölését és CSS-ét a 2026-os forrásból kell
  átvenni** (a stíluslapot fájlként, változatlanul; a jelölést ugyanazokkal az osztályokkal, ugyanabban a sorrendben), és CSAK a
  kiszolgálást kell szerveroldalira írni. Ami a szerveroldal miatt mégis kell, az KÜLÖN fájlba kerül, megindokolva. Ez a
  különbség a „hasonló” és az „ugyanaz” között. (A programkereső első változata értelmezésből épült — a szűrők oldalra kerültek,
  a térkép helye elveszett, a sorok lazábbak lettek; vissza kellett csinálni.)
- Ami egy KÉSŐBBI körhöz tartozik (pl. kedvencek, naptár, térkép, mozgás-/dekor-réteg), az nem maradhat el szó nélkül:
  az `ALLAPOT.md`-be kerül, melyik körben épül meg.
- *Előzmény:* a PROMPT-11 első részében három helyen tértünk el (a felugró ablak helyett a program lapja, a „Napszak”
  szűrő és a napi kiemelt sáv elhagyása) — a tulajdonos mindhármat visszakérte.

## 2/e. A PUBLIKUS FRONTEND 1:1 JÖN ÁT A 2026-OSBÓL (tulajdonosi döntés, 2026-10-30)

🔴 **A 2027-es publikus oldal PONTOSAN úgy néz ki és úgy viselkedik, ahogy a 2026-os ma.**
Nem hasonlóan, nem egyszerűsítve, nem „korszerűbben". **Ugyanúgy.**

**Ez a technológiára nem vonatkozik** — a kiszolgálás szerveroldali lesz, a szűrés valódi
adatbázis-lekérdezés. **A látható viselkedésre és a kinézetre viszont igen.**

### Amit ez tilt

- Funkciót **kihagyni**, mert egyszerűbb nélküle.
- Viselkedést **lecserélni** egy másikra, mert az „jobb" vagy „szabványosabb".
- Látványelemet **elhagyni**, mert dekoratív.

**Ha egy funkcióhoz hiányzik egy adatmező, akkor a MEZŐT kell felvenni, nem a funkciót elhagyni.**

### Ha valamit mégis ki akarsz hagyni

**Előbb kérdezd meg.** Az „egyszerűbb így" nem indok. Ha a kihagyás technikai okból indokolt
(pl. a látványelemek egy közös rétegben készülnek el később), azt **írd fel későbbre az
`ALLAPOT.md`-be** — de ne tüntesd el szó nélkül.

### Konkrétumok, amiket 2026-10-30-án kellett visszakérni

- **A listából FELUGRÓ ABLAK nyílik**, nem a program lapja. *(A részletes lap megmarad, mert
  keresőoptimalizálás szempontjából fontos — de a listából a felugró nyílik.)*
- **A „Napszak" szűrő kell**, nem helyettesíti a napszakonkénti csoportosítás.
- **A napi kiemelt sáv kell** — ehhez a „kiemelés" mezőt fel kell venni az adatmodellbe.

## 3. Állandó szabályok

- **Token-szabály:** oldalra/komponensre szűkített `:root`-felülírás **TILOS**. Minden téma-tulajdonú
  token (szín, betű, forma, mozgás, firka) a `/tema`-ból publikált témából jön. Saját token-NÉV
  megtartható, ha a témára van kötve (`--ink:var(--fg)`). Téma nélkül a kiszolgálás álljon meg hibával.
- **A Filament témáját SOHA nem linkeljük a publikus lapra.** Behúzza a Tailwind preflightját, ami
  globálisan nullázza a margókat és a címsorstílusokat. A két CSS-világ szerkezetileg elkülönül:
  a Filament a saját vázát használja, a publikus oldal a mienket.
- **Négy-hely szabály:** ha egy funkciót kivezetünk, a felület, a séma, a tárolt érték és minden
  hivatkozás is menjen vele. Holt kód nem maradhat.
- **Néma hiba tilos.** Ha valami nem sikerül, az látszódjon — emberi nyelven a felületen, vagy
  hibával álljon meg. Sikert jelenteni úgy, hogy nem történt semmi: a projekt legdrágább hibafajtája.
- **Egy forrás:** ugyanaz az adat vagy szabály ne legyen két helyen leírva (státusz-szűrő,
  verzió-jelölő, rétegsorrend) — mert elcsúsznak.
- **Egy skála a rétegsorrendre (z-index)**, egy helyen. Ne foltozzuk egyedileg.
- **Kép csak egyszer vágódik:** a kép azon az arányon készüljön, amin megjelenik.
- **A mobil a fő nézet:** minden változást 375 px-en is ellenőrizni kell.
- **AI soha nem generál tényadatot** (dátum, idő, helyszín, ár, fellépő). Minden AI-kimenet emberi
  jóváhagyásig draft.
- **Jelszót nem gépelsz.** A cPanel- és adminjelszót a felhasználó írja be.
- **`elo.forgatag.ro` és minden belső cím:** publikus szövegbe, levélbe SOHA nem kerülhet.

## 4. Jogosultság — ez a legkockázatosabb rész

Szerepek: szuperadmin · programkoordinátor (jóváhagyó) · **kategóriagazda (SOR-SZINTŰ jog: csak a
saját kategóriája)** · fordító · arculat-szerkesztő · olimpia-koordinátor · önkéntes-koordinátor · csak-olvasó.
**Az önkéntes-jelentkezéseket (kiskorúak adatai) CSAK a szuperadmin és az önkéntes-koordinátor látja** (`UserRole::canManageVolunteers`).

⚠️ **A sor-szintű szűkítés felületenként hat** (lista, globális keresés, kapcsolat-kezelők, export,
import). Ha egyet kihagyunk, az adatszivárgás. **Kötelező: modell-szintű globális scope, NEM
felületenkénti felülírás.** Külön figyelem: a Filament `ImportAction` alapból nem ellenőriz
jogosultságot soronként.

**Így van megépítve (2026-10-21) — ehhez igazodj, ne kerüld meg:**
- **Mit tehet** egy szerepkör: `App\Enums\UserRole` (a mátrix EGY helyen) → `app/Policies` (az alap
  `Policy` mindent tilt). A panel `strictAuthorization()`-nel fut: policy nélküli új modell lapja hibával
  áll meg, nem nyílik ki mindenkinek. **Új modell = új policy.** Új lap (Page) = saját `canAccess()`.
- **Melyik sorokon:** `App\Models\Scopes\RowAccess` (egy forrás) → `ProgramScope` a programon,
  `ProgramChildScope` (`RowRestrictedChild` trait) az időponton, fordításon, naplón. **Írásra is**: a
  modellek `saving`/`deleting` őre idegen kategóriába nem enged írni (ez fedi az importot soronként).
  Az elsődleges kategória dönt; kategória nélküli kategóriagazda SEMMIT nem lát. Ha új modell programhoz
  tartozik, kapja meg a `RowRestrictedChild` traitet.
- **Szivárgás-biztos alapállás:** a szűkítés minden kérésben hat, ahol a belépett admin kategóriagazda.
  A beküldő lapok (`BekuldoBelepve`) a `bekuldo` őrre állnak át. ⚠ A jövőbeli **publikus oldal** kéréseiben
  ugyanígy át kell állni (különben egy belépett kategóriagazda kevesebb programot látna a nyilvános lapon).
- ⚠ **Belépett felhasználó nélkül NINCS szűkítés** (parancssor, ütemező, sorba tett feladat). Ezért
  **export/import CSAK szinkron futhat** (`QUEUE_CONNECTION=sync`), vagy a feladat maga állítsa be a
  felhasználót. Nyers `DB::table()` / `Builder::insert()` megkerüli a modellt — admin-felületen tilos.
- Tesztek: `tests/Feature/SorSzintuJogTest.php` — a hat felület külön-külön. **Ellenpróbával mérve:** a
  szűkítést kikapcsolva 9 teszt elbukik.
- **Élesben mérve (proba.forgatag.ro, 2026-10-21), kategóriagazda-fiókkal, böngészőből:** idegen
  kategóriájú program → a lista üres · a globális kereső nem találja · a begépelt `/admin/programok/{id}`
  404 · a `/foto` 404.

## 5. Fordítás

HU a forrásnyelv, RO a fordítás. **Gépi fordítás Claude API-val**, hatóköre **CSAK a beküldött
programok** (cím, leírás, jegyinfó) — azok külsős szövegek. A saját tartalmainkat (hírek,
kategória- és helyszínnevek, menü) **kézzel** fordítjuk.

- Megjelenítési sorrend: `approved` → `reviewed` → `machine_translated`.
  **Az `outdated` KIMARAD** — ott a magyar szöveg látszik, mert a régi román téves adatot tartalmazhat.
- **Az emberi fordítás sérthetetlen:** a gépi futás nem írhat felül `reviewed`, `approved` és
  `outdated` sort sem.
- **Kötelező ellensúly:** az `outdated` sorok feltűnően látszódjanak a jóváhagyási sorban.
- **A fordítás NEM polimorf táblában él.** Gyűjteményenkénti fordítás-tábla, valódi idegen kulccsal.
  (A 2026-os rendszer egyetlen szabadszöveges `entity` oszlopot használt — emiatt nem lehetett a
  fordítást a program lapján megmutatni, és emiatt született minden kerülőút. Ezt most elkerüljük.)

## 6. Mi költözik át a 2026-os repóból

**Átvesszük** (`../forgatag-os`-ból, olvasásra):

| Mit | Honnan |
|---|---|
| Kezdő tartalom: kategóriák, helyszínek, szponzorszintek, napok, védett nevek — **egyszeri betöltéshez**, lásd a 2/b pontot | `seed/` |
| CSS-tokenrendszer, Amphora-arculat | `frontend/src/styles/` |
| Önhostolt betűk (Archivo, Instrument Serif, Tingler Print) | `frontend/public/fonts/` |
| Várstérkép SVG | `frontend/public/terkep/varterkep-vektor.svg` |
| Képanyag, galériák | `tooling/gallery-src/`, Directus-asset export |
| Firka-motívumok | `frontend/public/` |

**NEM vesszük át:** az Astro frontendet · az öt Node-API-t (`submit-api`, `volunteer-api`,
`olympics-api`, `escape-room-api`, `favorites-api`) · a `build-runner`-t · a Directus-séma eszközöket ·
a `scripts/deploy-nas.sh` és `publish-live.sh` szkripteket · a `docker-compose.yml`-t · a `HANDOFF.md`-t.

**Betűhiba, amit NE hozzunk át:** a Tingler Print csak 400-as vastagságban létezik; ha 700-asként
kérjük, Androidon körvonalas lesz. Mindenhol, ahol fejcímbetű van, 400 legyen, és `font-synthesis: none`.

## 7. A 2026-os év sorsa — EZ A LEGUTOLSÓ LÉPÉS

⛔ **A fejlesztés teljes ideje alatt a 2026-os oldalhoz NEM nyúlunk.** A `forgatag.ro` gyökerében él
tovább, változatlanul, amíg a 2027-es rendszer el nem készül.

Az archiválás és az átkapcsolás **ugyanaz az esemény, a legvégén**. Akkor:
`forgatag.ro/forgatag2026` almappába kerül (tulajdonosi parancs) · egy újraépítés kell
`/forgatag2026` alapúttal, mert a belső hivatkozások ma gyökérből indulnak · a kedvencek-gomb
kiveendő, mert a NAS-ra hívott · **a 2026-os programokat nem importáljuk**, néhányat csak tesztelésre.

## 8. Hol tartunk

**0. Próbatelepítés — KÉSZ (2026-10-12).** `https://proba.forgatag.ro/admin` él (Laravel 13 + Filament 5).
Tároló a szerveren: `/home/forgatag/public_html/forgatag2027`, az aldomain gyökere a `public/`.
Kijuttatás: `git push` → cPanel Git Version Control → **Update from Remote** → **Deploy HEAD Commit**.

**1. Adatmodell — kész helyben:** kategóriák, helyszínek (hierarchia + térképmezők), programgazdák
(+ kategória-pivot), programok (+ további kategóriák), időpontok, program-fordítások (valódi FK,
egyedi kulcs), szponzorszintek; `forgatag:torzsadatok` (csak üres táblába ír; a beállításoknál
csak a hiányzó blokkot hozza létre).

**Beállítások (2/b):** `settings` tábla, blokkonként egy sor (`festival`, `submission`,
`notifications`), kezdőérték: `seed/settings.json`. Lap: `App\Filament\Pages\Beallitasok`
(új blokk = új Section + a `BLOKKOK` lista + a seed). Olvasók: `App\Support\Settings`,
`App\Support\Festival` (a napokat SZÁMOLJA: kezdő − előkészítő napok … záró),
`App\Support\Submission::isOpen()` (kapcsoló ÉS határidő — az űrlap és a szerver is ezt kérdezi).
Értesítési témák: `App\Enums\NotificationTopic` (a téma kód, a címek a Beállításokban).
Admin-lapok közös alapja: `App\Filament\Resources\Resource`; a gombok magyar címe az `AppServiceProvider`-ben.

A médiatár, a galériák és a támogatók (logóval) elkészültek — lásd lent, „Médiatár”.
**A védett nevek átköltöztek (2026-11-18, PROMPT-19):** a Beállítások „Gépi fordítás” blokkjába (`settings.translation`); a
`do-not-translate.json` csak a kezdőérték.

**2. Programbeküldő űrlap — kész helyben (2026-10-12).** `/bekuldes` (belépés: `/bekuldes/belepes`).
Mezők/szabályok/hibaszövegek a 2026-os `submit-api`-ból; a leírás EGY helyen: `App\Support\SubmissionForm`
(űrlap + szerver), validáció+mentés: `App\Services\ProgramSubmission`, szövegtisztítás: `App\Support\TextCleaner`
(párja: `public/js/bekuldes.js`). Belépés: külön `bekuldo` őr (`program_managers`), a Filament `authGuard('web')`.
Fotó: nem nyilvános tár (`storage/app/private/bekuldesek/`, `program_items.photo_path`) — ELŐBB a fotó, és
ha nem megy, a program nem jön létre (+ koordinátori levél). Levelek: `App\Support\BekuldesLevelek` →
`Notifier` (soha nem dob: a mentés utáni levélhiba nem lehet „sikertelen beküldés”). Jóváhagyási levél:
`ProgramItem::updated` (draft/pending → published). Korlát: `throttle:bekuldes` (30/óra/IP), belépés 5 hiba → 15 perc.
A lapok szín/betű/forma/mozgás tokenjei a publikált témából jönnek (lásd „Téma-alap”).
Tesztek: `tests/Feature/ProgramBekuldesTest.php` — a `vendor/` dev-csomagok nélkül van a tárolóban, ezért a
tesztet a konténerben egy másolatban futtatjuk (`/tmp/proj`, ott `composer install`), a `vendor/`-hoz nem nyúlunk.
**Élesben mérve (proba.forgatag.ro, 2026-10-12):** a levél kimegy (SMTP `noreply@forgatag.ro`,
`mail.forgatag.ro:465`, `MAIL_SCHEME=smtps` a szerveri .env-ben; a koordinátori levél megérkezett) ·
9,99 MB-os fotó felmegy, 2,5 mp (PHP: `upload_max_filesize=12M`, `post_max_size=16M`, cPanel
„Select PHP Version → Options”) · a belépési zárolás működik (a 6. próbára zár). **Csapda:** a szerveri
.env-ben a `MAIL_MAILER` csak EGYSZER szerepeljen — a Laravel az ELSŐ előfordulást veszi.
A jóváhagyási levél: élesben mérve 2026-10-21 (lásd a programlista bekezdését).

**„Felhasználók” menücsoport — kész helyben (2026-10-13).** Két lap: `Users\UserResource`
(admin-felhasználók; saját magát senki nem törölheti) és `ProgramManagers\ProgramManagerResource`
(programgazdák: név, e-mail, jelszó, aktív, kategóriák). Új programgazda → **üdvözlő levél** a belépési
címmel, a jelszóval és a kategóriák linkjeivel (`BekuldesLevelek::udvozlo`); üres jelszómezőnél a rendszer
generál (`ProgramManager::generatePassword`). Ha a levél nem megy ki, a koordinátor tartós figyelmeztetést
lát a jelszóval. **Elfelejtett jelszó:** `/bekuldes/jelszo` (`JelszoController`), külön jelszókezelő
(`program_managers`) és külön token-tábla; a válasz nem árulja el, létezik-e a cím; a link 60 percig él,
egyszer használható. Az ideiglenes `forgatag:programgazda` kivezetve (kód, `.cpanel.yml`, minta-.env;
a szerveri .env `PROGRAMGAZDA_*` sorait a felhasználó törli).

**Szerepkörök + sor-szintű jog — kész helyben (2026-10-21).** Részletek a 4. pontban. `users.role`
(új fiók: csak olvasó; a migráció a MEGLÉVŐ fiókokat szuperadminná tette), `category_user` pivot.
Kategóriagazda: csak a saját kategóriái, átnéz/jóváhagyásra küld/visszaküld, **jóváhagyni nem tud**.
Koordinátor: mindent lát, jóváhagy, programgazdák + Beállítások. Admin-felhasználók: csak szuperadmin.
Saját szerepkörét senki nem állíthatja át (kizárás ellen).

**Programlista + jóváhagyási sor — kész helyben (2026-10-13).** `ProgramItems\ProgramItemResource`
(`/admin/programok`, a menüben a Vezérlőpult után, jelvény: hány vár jóváhagyásra). Fülek: Teendő (alap) ·
Közzétéve · Mind; szűrők: állapot, kategória (elsődleges), helyszín, nap, fotó, elavult fordítás.
Mobilon csak cím (alatta kategória + első nap) és állapot; a sor maga a link.
**Lépések EGY helyen: `App\Services\ProgramReview`** — draft →(Jóváhagyásra küldés)→ pending_review
→(Jóváhagyás)→ published; **Visszaküldés javításra** (draftból és pending-ből, kötelező indok, levél a
beküldőnek a javítás linkjével) → draft. Jóváhagyni csak pending_review-ból lehet, és csak ha nincs
akadály (`approvalBlockers`: fotó + a FÁJLJA is megvan, jog-nyilatkozat, kategória, helyszín, időpont) —
a szerver is ellenőrzi, nem csak a gomb szürke. A jóváhagyási levelet továbbra is a modell `updated`
eseménye küldi; az eredménye (`$approvalMailSent`) a gomb visszajelzésében látszik (kiment / NEM ment ki).
**Napló:** `program_review_events`, APPEND-ONLY (a modell tiltja a módosítást/törlést); a beküldés és a
beküldő javítása is ide ír. A visszaküldés indokának egyetlen helye ez — a beküldő a „Saját
beküldéseim” lapon ebből látja (`ProgramItem::openReturn`).
**Fotó az adminnak:** `/admin/programok/{id}/foto` (`Admin\ProgramFotoController`), a panel
`authenticatedRoutes`-ában — csak belépett admin. **Elavult fordítás:** piros jelvény a listában, piros
figyelmeztetés + kiemelt sor a program lapján (a fordítás szekció előkészítve, ma még üres).
Szerkesztés és új program felvitele az adminban: még NINCS (későbbi kör).
**Élesben mérve (proba.forgatag.ro, 2026-10-21):** a teljes út (beküldés → jóváhagyásra küldés →
jóváhagyás) működik; a fotó az admin program-lapján látszik; a gomb zöld visszajelzést adott, és a
jóváhagyási levél pár másodperc alatt megérkezett a programgazda postafiókjába.

**Téma-alap — kész, élesben mérve (2026-10-21).** A téma mint ADATFORRÁS; a szerkesztője lent.
- **Adat:** `theme_versions` tábla, APPEND-ONLY (`App\Models\ThemeVersion`); a LEGUTOLSÓ sor a kint lévő
  téma. Kezdőérték: `seed/tema/tema.json` + `seed/tema/fajlok/` — a `forgatag:torzsadatok` tölti be
  (`Theme::importSeed`, csak üres táblába). A 2026-os adathoz képest: a „Komponensek” megszűnt
  (`colors.badgeMaBg`/`badgeMaFg`, `header.navbarBlur`; a chat-gomb kapcsolója kimaradt), a firkák
  `doodles.motifs` (6 fájl, a 2026-os `custom` helyett), a `version/_fgv/meta` helyett a tábla sora.
- **CSS:** `App\Support\ThemeCss::generate` (a 2026-os `themeToCss` átirata, SZIGORÚ: hiányzó kötelező
  mező → hiba, nincs tartalék). Fájlba íródik: `public/arculat/tema-<a CSS tartalmának lenyomata>.css`
  — bármilyen változás (adat VAGY generátor-kód) új fájlnevet ad, a gyorsítótár magától frissül.
  A telepítés kiírja (`forgatag:tema-css` a `.cpanel.yml`-ben); ha mégis hiányzik, az első kérés
  (`Theme::cssUrl`). Téma nélkül a lap 500-zal áll meg.
- **Fájlok:** logó, fejléc-logó, favicon, 6 firka = valódi fájl a `public/arculat/fajlok/` alatt,
  lenyomatos névvel (`Theme::storeAsset`; az SVG tisztítva). A téma-adat csak ilyen helyi útvonalat
  fogadhat el; `admin.forgatag.ro`/`elo.forgatag.ro` a publikáláskor tiltott. A `public/arculat/`
  a `.gitignore`-ban van (a szerveren keletkezik — nem piszkítja a munkafát).
- **Olvasók:** `Theme::cssUrl()`, `assetUrl('logo'|'logoHeader'|'favicon')`, `motifSvg(0–5)`,
  `fontPreloads()`, `get('colors.bg.dark')`. Betűk: `ThemeCss::FONTS` (csak önhostolt, a valódi
  vastagság-tartománnyal és dőlt-adottsággal). **Címbetű-szabály (6. pont, Tingler csak 400):** ahol
  `var(--font-head)` szerepel, oda `font-weight:var(--head-wght)` / `var(--head-wght-2)`; ahol
  `var(--font-accent)`, oda `font-weight:var(--accent-wght)` + `font-style:var(--accent-style)` —
  különben a környező szöveg 700/800-át örökli. A generátor a betű tartományán kívüli vastagságot
  hibával elutasítja; a `fonts.css` tiltja a mesterséges vastagítást (`font-synthesis:none`); a
  `TemaTest` minden `public/css/*.css` szabályt végigellenőriz. A firka-dekor
  jelölése a lapokon: `[data-decor="hero"|"ambient"]` réteg + `.decor` elem (a téma sűrűség/mozgás
  beállítása erre hat).
- Tesztek: `tests/Feature/TemaTest.php`; a `tests/TestCase.php` minden adatbázisos tesztnek betölti a
  kezdő témát (hamis arculati tárba), és törli a `Settings` statikus gyorsítótárát (különben a tesztek
  között átszivárog, és elrejti, ha egy teszt nem állítja be a beállításait).

**Arculat-szerkesztő (`/admin/tema`) — kész helyben (2026-10-21).** Filament-lap (`App\Filament\Pages\Tema`,
menüpont: „Arculat” — kivételes saját menüpont, PROMPT-06), 11 szekció a 2026-os feliratokkal.
- **A leírás EGY helyen:** `App\Support\ThemeEditorSpec` — szekciók, feliratok, súgók, tartományok,
  kontraszt-szabályok. Ebből épül a felület, ÉS ebből ellenőriz a szerver (`validate`: a megengedett
  SZERKEZET a `seed/tema/tema.json` — ismeretlen mező hiba, így kivezetett kulcs importtal sem jön vissza).
- **Élő előnézet szerver nélkül:** `public/js/tema-szerkeszto.js` + `public/js/tema-css.js` (a PHP
  `ThemeCss` BETŰHŰ párja; a táblázatokat a szerver adja). A szerkesztő betöltéskor összeveti a két
  generátor kimenetét, eltérésnél piros figyelmeztetés. **Ha a `ThemeCss`-t módosítod, a JS-t is.**
  Az előnézet iframe: `resources/views/tema/elonezet.blade.php` (a valódi publikus CSS-sel, Filament nélkül).
- **Végpontok:** `Admin\TemaController` (`/admin/tema-api/*`): vázlat, publikálás, feltöltés, gyári,
  verzió, előnézet. A JSON-t NYERSEN olvassa (a `ConvertEmptyStringsToNull` az üres szöveget null-ra
  cserélné — a témában az üres szöveg érvényes érték).
- **Piszkozat:** `theme_drafts` (egy közös sor, `base_version_id`-val; ha közben más publikált, figyelmeztet).
  **Publikálás:** `Theme::publish` — szerkezet + értékek + fájlok + **kontraszt** (`ThemeContrast`, mindkét
  mód); hiba esetén csak írásos (≥10 karakteres) felülbírálással, ami a verzión marad (`contrast_override`).
  **Előzmény:** az utolsó 10, „Betöltés” → a szerkesztőbe, kikerülni publikálással (különbséggel).
- **Jog:** `UserRole::canEditTheme` (szuperadmin, arculat-szerkesztő). Az arculat-szerkesztőnek a
  nyitólap (`App\Filament\Pages\Dashboard`) a `/admin/tema`-ra irányít; minden más lap 403/404.
- Tesztek: `tests/Feature/TemaSzerkesztoTest.php` (jog szerepkörönként külön futásban — egy teszten belüli
  felhasználóváltást az `AuthenticateSession` kiléptetésnek venné).

**Médiatár — kész helyben, a 2026-os képanyaggal (2026-10-22, PROMPT-07).** Döntések: 2/d.
- **Csomag:** Curator 5.6 (`awcodes/filament-curator`). Beállítás: `config/curator.php` (lemez, a mi
  modellünk/lapjaink). A Glide-kulcs: `CURATOR_GLIDE_TOKEN`, ha nincs, az `APP_KEY`-ből származtatva — így
  egy környezet sem indulhat nélküle, és titok nem kerül a tárolóba.
- **Tárolás:** `mediatar` lemez = `public/mediatar/` (nyilvános, symlink nélkül; `.gitignore`-ban, csak a
  szkript-tiltó `.htaccess` van a tárolóban). Méretváltozatok: `/curator/...` (Glide, gyorsítótár:
  `storage/app/.cache`). A 16 MP fölötti képekhez ezen az útvonalon 512 MB memória (`AppServiceProvider`).
  **A tárhelyen GD kell** (Select PHP Version) — a helyi Docker-képbe bekerült (gd, exif).
- **Modell:** `App\Models\Media` (a Curator `curator` táblája + `rights_holder`, `license`, `photographer_credit`,
  `origin`, `legacy_id`, `legacy_note`). **Jogállás-őr EGY helyen:** `Media::jogallasHiba()` — `origin=bekuldes`
  → licenc kötelező, `ismeretlen` tilos, jogtulajdonos kötelező; adminban feltöltött → alapérték „Saját forrás”.
  **Törlés-őr:** `Media::usages()` (galéria, logó, borító, arculat) — használt kép nem törölhető (policy + modell + FK restrict).
- **Gyűjtemények:** `media_collections` + pivot. Rendszer-gyűjtemények: `App\Enums\Gyujtemeny` (a kód ezekre hivatkozik,
  nem törölhetők/nevezhetők át); a felhasználó sajátot is létrehozhat. **„Rendezetlen” = egyetlen gyűjteményben sincs**
  (nem tárolt). **A gyűjtemény a feltöltés helyéből:** `App\Filament\Forms\MediaPicker::make(...)->gyujtemeny(...)`
  → `App\Livewire\MediaPanel` (zárolt tulajdonság). ⚠ A Curator a feltöltést `self::createMediaFiles()`-szel hívja,
  ezért a panel az `addFilesAction` testét veszi át — csomagfrissítéskor összevetendő.
- **Admin:** „Médiatár” önálló menüpont; a Galériák és a Támogatók 2026-10-28 óta a „Tartalom” csoportban. A médiatár lapja:
  `App\Filament\Mediatar\*` — SZÁNDÉKOSAN a felfedezett `Resources` mappán kívül (a bővítmény regisztrálja; különben
  kétszer kerülne a menübe). Bal oldalt gyűjtemény-lista (mobilon vízszintes sor), tömeges „Áthelyezés gyűjteménybe” /
  „Hozzáadás gyűjteményhez” / „Kivétel”. Jog: `UserRole::canManageMedia` (szuperadmin, koordinátor).
- **Az admin saját témája:** `resources/css/filament/admin/theme.css` → **`npm run admin-tema`** →
  `public/css/admin-tema.css` (a tárolóban; a szerveren nincs Node). A Curator nézetei Tailwind-osztályokat
  használnak — **új Filament-nézet/osztály után újra kell fordítani**, különben az új osztály hatástalan.
  ⚠ A Filament closure-paramétereit NÉV szerint adja (`$query`, `$record`): más névvel üres Builder jön, némán.
- **Jóváhagyáskor zárt tár → médiatár:** `App\Services\ProgramPhoto::publish` (a `ProgramReview::approve` lépésében,
  a státuszváltás ELŐTT; ha nem sikerül, a jóváhagyás sem, a levél sem megy). A beküldött eredeti a zárt tárban marad;
  a program `cover_media_id`-je a médiatár-képre mutat („Programok”, `origin=bekuldes`, „minden jog fenntartva”,
  jogtulajdonos = a programgazda). A program lapja mutatja, megtörtént-e.
- **Arculat (6. adósság törlesztve):** a téma fájljai ugyanott maradnak (`public/arculat/fajlok/`), a médiatár egy sort
  kap róluk (`disk=arculat`, „Arculat” gyűjtemény) — `App\Support\ArculatMedia`, a `Theme::storeAsset` hívja. Nem
  törölhetők, nem cserélhetők a médiatárból (a /tema-ban cserélhetők).
- **Galéria, támogató:** `galleries` + `gallery_media` (sorrend), `sponsors` (évhez kötve, `logo_media_id`).
  `sponsor_tiers.year`: év nélkül = a 2027-es kezdőlista; `2026` = a 2026-os szintek (más nevek!).
- **A 2026-os behozatal:** `forgatag:mediatar-csomag` (FEJLESZTŐGÉPEN, a mentésből) → `database/import/mediatar-2026.json`
  (minden fájl sorsa; személyes adat nincs benne) + `import-2026-N.zip`-ek (a mentés mellé, `MENTES-2026/import-csomag/`).
  `forgatag:mediatar-import` (a TELEPÍTÉS utolsó lépése): a `storage/app/import-2026/` zip-jeiből, sha256-tal
  ellenőrizve, ismétlés-biztosan (`legacy_id`); a teljesen behozott zip-et törli; számszerű jelentés a médiatár
  lapján (`storage/app/import-2026/jelentes.json`), hiánynál piros és a parancs hibával lép ki.
  **Helyben mérve:** 1091 = 1031 médiatár + 26 zárt tár + 34 kihagyott; galéria 467/467, logó 112/112; ~70 mp.
  A hír-, csapat-, kézműves-, aloldal-képek eredete a `legacy_id`/`legacy_note`-ban — a tartalmi kör ezen köt be.
- Tesztek: `tests/Feature/MediatarTest.php` (15 teszt: feltöltés-hely → gyűjtemény, áthelyezés, licenc két esete,
  jóváhagyás/visszaküldés, Programok-2026-őr, törlés-őr, arculat, jog, behozatal + sérült fájl).

**Tartalom: hírek, menü, aloldalak — kész helyben (2026-10-28, PROMPT-08).** „Tartalom” menücsoport
(`NavigationGroup::Tartalom`: Hírek · Menü · Aloldalak · Galériák · Támogatók; a Médiatár önálló menüpont).
Jog: `UserRole::canManageContent` (szuperadmin, koordinátor) → `TartalomPolicy` (+ `PagePolicy`: rendszerlap nem törölhető).
- **Modellek:** `NewsItem` (HU/RO, `cover_media_id`, `status` = `ContentStatus`, `published_on`), `Page` (+ `PageText`: a
  sablon szerkeszthető kulcsai, nyelvenként vagy képpel; + `PageBlock`: richtext/image/cta/divider/videos, `show_hu/ro`),
  `Menu` + `MenuItem` (fa: `parent_id`, `type` = `MenuItemType` page/link/group, `show_hu/ro`). Minden kép a médiatárra mutat,
  restrict-tel; a `Media::usages()` mindet ismeri (használt kép nem törölhető). Rendszerlap (`is_system`): a slug fix, nem törölhető
  (`Page::booted`). Saját tartalom = KÉZZEL fordított, sima `_hu/_ro` mezők (a fordítás-táblák csak a programé).
- **A menüfa EGY író-útja: `App\Support\MenuTree`** (`save` a teljes fára, `move` a nyíl-gombokra; `MAX_DEPTH = 2`; hibás fát
  nem ír ki félig). A szerkesztő `App\Filament\Pages\Menuk` + `resources/views/filament/pages/menuk*.blade.php` +
  `public/css/menu-szerkeszto.css` — **fa-bővítmény NINCS** (szándékosan); a húzás a Filament beépített `x-sortable`
  direktívája (közös `x-sortable-group` → szintek között is). A húzás után a böngésző a TELJES fát küldi (`mentFa`).
- **TESZTADAT (tulajdonosi szabály): `is_test` hírnél és programnál → `App\Support\Tesztadat`** (counts/purge — ÚJ teszt-hordozó
  gyűjtemény = új sor mindkettőben). Látszik: TESZT jelvény, nyitólapi figyelmeztetés (`App\Filament\Widgets\Figyelmeztetesek`);
  törlés: Beállítások → Tesztadatok, vagy `forgatag:tesztadat-torles`. Teszt-programok törlése az adatbázis kaszkádjával (a napló
  append-only modellje így nem akad el). **Ami tesztre jön be, MINDIG `is_test`-tel jöjjön.**
- **A 2026-os tartalom:** `forgatag:tartalom-csomag` (FEJLESZTŐGÉPEN, a mentésből; a dump-olvasó közös: `App\Support\Mentes2026`)
  → `database/import/tartalom-2026.json`; `forgatag:tartalom-import` (a TELEPÍTÉS része, a médiatár-behozatal után): lapok/menük
  csak üres táblába, a teszthírek csak EGYSZER (jelölés: `storage/app/import-2026/tartalom.json` — fájlban, hogy az adatbázis-ürítés
  után ne jöjjenek vissza); hiányzó képnél semmit nem ír, hibával áll meg.
- **5. adósság őre:** `SubmissionForm::unknownSlugs()` → piros figyelmeztetés a nyitólapon; a seed-lista: 2026-os végleges 23.
- **Szövegszerkesztő EGY helyen: `App\Filament\Forms\Szovegszerkeszto`** (2026-10-29) — Filament RichEditor (TipTap,
  WYSIWYG), a tárolt érték HTML; saját „HTML” eszköz (`htmlForras`: ablak a forrással → `setContent` vissza a szerkesztőbe);
  szövegbe ágyazott feltöltés KI (a kép a médiatárban él). Markdown → HTML: `App\Support\TartalomHtml` (a migráció és a
  2026-os behozatal is ezt hívja; escape-el, ismételhető). ⚠ Publikus megjelenítéskor a HTML-t szűrni kell.
- Tesztek: `tests/Feature/TartalomTest.php` (10: slug-őr, menüfa + nyilak + mélység, nyelvenkénti rejtés, rendszerlap, tesztadat,
  behozatal számra, kategóriagazda 403 közvetlen címmel).

**Publikus váz — kész helyben (2026-10-29, PROMPT-09).** A Blade + htmx + Alpine + áthozott CSS együtt működik (mérve).
- **Szerkezet:** `layouts/app.blade.php` (a keret: head, meta, CSS, szkriptek) · `partials/header` · `partials/nav` (a menü két
  rajzolata) · `partials/footer` · `partials/social` · `partials/blokkok` · `hirek/index|_kartya|show` · `oldal/show` (saját lap) ·
  `oldal/<slug>` (rendszerlap saját sablonja; ma: `rolunk`) · `hamarosan`. Új lap a keretet `@extends('layouts.app')`-szel kapja.
- **Útvonalak (`routes/web.php` vége):** magyar a gyökérben, román `/ro/` alatt, UGYANAZOK (nevek `hu.*`/`ro.*`); `{lap}` a slug
  alapján (foglalt szavak kizárva). Rendszerlap saját sablon nélkül 404 (nem félkész lap). A gyökér a kezdőlapig a Hamarosan lap.
- **Nyelv:** `App\Support\Nyelv` (`ut()` a /ro előtag, `valaszt()`/`valasztHtml()` = románul üres → magyar). Felületi feliratok
  (gombok, lapozó): `lang/hu|ro/publikus.php` (kulcsaik egyeznek, teszt). TARTALOM nem kerülhet oda.
- **Szerkeszthető szövegek (9. adósság, a megépült lapokon törlesztve): `App\Support\LapSablon`** — laponként a kulcsok,
  emberi felirat, típus (sor/szoveg/kep/link), a 2026-os alapszöveg, cím-`csoport` (románul együtt esik vissza). A sablon CSAK
  `App\Support\LapSzovegek`-en át olvas; ismeretlen/hiányzó kulcs → HIBA (nincs beépített tartalék). `forgatag:lap-szovegek`
  (telepítés része): hiányzó kulcs létrehozása, üres mező kitöltése az alapszöveggel, kezdőkép (`seed/lapok/`) a médiatárba,
  a leírásból kikerült kulcs törlése. Kitöltött értékhez nem nyúl. Az admin (Aloldalak) a feliratot mutatja, a típus szerinti mezőt.
  **Új rendszerlap sablonja = új elem a `LapSablon::SABLONOK`-ban + `oldal/<slug>.blade.php`.**
- **Menü:** `App\Support\PublikusMenu::fa('main'|'archive')` — nyelvenként rejtve, vázlat-lapra nem visz, belső cím /ro-t kap.
- **HTML a szerkesztőből CSAK `App\Support\HtmlSzuro::tisztit`-on át** (engedélyezett címkék; Symfony HtmlSanitizer, a vendorban).
- **htmx-lapozás (hírek):** `?oldal=N` a címsorban; a lapozó `hx-boost` + `hx-select="#hirlista"`; a szerver MINDIG a teljes lapot
  adja (JS nélkül, a „vissza” gombnál is ugyanaz jön). `?oldal=1`/hibás → 301 a tiszta címre; túl nagy → 404.
- **JS-fájlok:** `public/js/vendor/htmx-2.0.4.min.js`, `alpine-3.14.9.min.js` (a `node_modules`-ból másolva, a `package.json`
  rögzített verzióival; a szerveren nincs Node). Az Alpine állapota (`menu`) a body-n. Menü és Borkert-ablak JS nélkül is nyílik (`:target`).
- **CSS:** `public/css/publikus.css` (közös: alap, fejléc, menü, lábléc, cikk, hírkártya, lapozó, blokkok, Hamarosan; a nem-téma
  tokenek és a rétegsorrend-skála `--z-*` itt, EGY helyen) + laponként saját fájl (`rolunk.css`, `@push('styles')`). A 2026-os
  beégetett színek téma-tokenre cserélve (`--lap-*` a világos sávokra). ⚠ `body{overflow-x:clip}` — NE `hidden`: a nyitott menü
  gyökér-zárolásakor a body görgető dobozzá válna, és a ragadós fejléc elszállna (mérve).
- 🔴 **GYORSÍTÓTÁR-TÖRŐ CÍM — EGY HELYEN (2026-11-01):** a szerver a statikus fájlokat 7 napig gyorsítótárazza (élesben mérve),
  ezért MINDEN saját CSS/JS a `@eszkoz('css/x.css')` Blade-direktívával kap címet (`App\Support\Eszkoz`: `?v=<a TARTALOM
  md5-lenyomata>`, hiányzó fájl → hiba; PHP-ban `Eszkoz::url()`, pl. az admin témája). A téma-CSS a fájlnevében kapja ugyanezt.
  Közvetlen `asset('….css|.js')` vagy `filemtime` sablonban TILOS — a `tests/Feature/EszkozTest.php` elbukik rajta.
- **A lábléc saját réteget kap** (`position:relative; z-index:var(--z-content)`): a design-lapok rögzített háttérrétege
  (`.fgl-atmo`, `z-index:0`) különben fölé rajzolódik, és a lábléc eltűnik (a programkeresőn így volt, 2026-11-01).
- **Hamarosan mód:** Beállítások → „Publikus oldal” blokk (`public.*`: kapcsoló, cím/szöveg HU/RO, lábléc-szöveg HU/RO) →
  `App\Http\Middleware\HamarosanMod` CSAK a publikus csoporton; belépett admin a valódi lapot látja, sárga sávval. `/hamarosan` mindig elérhető.
- **Világos mód a publikus oldalon: NINCS** (a 2026-os sötét-only marad; a ◐ csak a beküldő űrlapon) — konzervatív döntés, a tulajdonos kérheti.
- **Még nincs a publikus oldalon:** GTM (a téma `analytics.gtmId`-je — a próbaoldal ne mérjen a valódi fiókba; élesítéskor kell), a
  fejléc keresője (`header.showSearch` — a programkeresővel jön), saját 404-lap.
- Tesztek: `tests/Feature/PublikusVazTest.php` (14: kulcsok/beégetett szöveg, hiányzó kulcs = hiba, szinkron, admin-felirat, román
  tartalék + cím-csoport, menü nyelvenként, lapozás JS nélkül + 301/404, közzétett hír, HTML-szűrés, nincs Filament-CSS, Hamarosan).
- **A szakaszok visszafejtése:** a `@section('x', $ertek)` ESCAPE-elve tárol, ezért a keret (`$szakasz(...)`) visszafejti, mielőtt újra
  escape-elné — enélkül egy „&” a címben `&amp;amp;` lesz, a megosztási kép címe eltörik (javítva 2026-10-30).

**Programkereső — 1. rész kész helyben (2026-10-30, PROMPT-11).** A 2. rész (térkép, helyszín- és kategórialap): `ALLAPOT.md`.
🔴 **A KINÉZET ÉS A JELÖLÉS A 2026-OS, BETŰRE (2/e) — nem értelmezve újraépítve.** Ez a második nekifutás: az első saját
elrendezést épített (bal oldali szűrőoszlop, lazább sorok), a tulajdonos visszakérte a 2026-osat.
- **CSS:** `public/css/programkereso.css` = a 2026-os `programkereso/style.css` **változatlan másolata**; egyetlen gépies eltérés:
  a cím-/hangsúlybetűs szabályokban `font-weight:400` → `var(--head-wght)`/`var(--accent-wght)` (a TemaTest szabálya, értéke 400).
  **Ne szerkeszd értelmezve.** A szerveroldali kiszolgálás miatti kevés kiegészítés KÜLÖN: `programkereso-szerver.css` (a gombokban
  ülő rejtett rádió/jelölőnégyzet, a lista-kereső `hidden`-je, a még tiltott gombok halványítása). Mellette a közös `rail.css`.
- **Jelölés:** `programok/index.blade.php` = a 2026-os `body.html` sorrendje és osztályai (intro + mobil eszközsáv, beúszó sáv
  `#pkUtil`, `#pkSheetScrim`, a szűrő-szekció — itt `<form class="pk-explore" data-section="programs-explore" id="pkUrlap">` —,
  mobil térképlap `#pkMapSheet`, találatok `[data-section="programs-results"] > .wrap` = `#pkActive` · `#pkUtilSentinel` ·
  `#pkHighlight` · `#pkResults` · `#pkMapCol`, fix mobil sáv `#pkMobar`, felugró `#pkModal`). A JS által épített 2026-os részeket
  a szerver rajzolja, ugyanazzal a jelöléssel: `_kartyak` (= `card()`), `_csoportok` (= `dayparts/groupBlock`), `_aktiv`
  (= `renderActive`), `_kiemelt`, `_eredmeny` (= `renderResults`), `_opciok` (= `optRow`), `App\Support\ProgramJelzesek`
  (= `flagsOf`), `_felugro` (= `modal.html` + `program-modal.js`). Egyetlen jelölési eltérés: a leírás tárolója `div` (2026: `p`).
  ⚠ **SEBESSÉG:** soronként ismétlődő elemet (kártya, szűrő-sor, jelzés) NE külön beillesztett sablonként rajzolj — egy sablon
  a teljes listára (`@foreach` benne), a soronkénti apróság PHP-ban. Mérve 2026-11-01: a soronkénti `@include` a kérés
  idejének ~80%-a volt (763 → 169 ms), az adatbázis ~16 ms (indexelés nem kellett).
- **A keret térköze:** a lap a `@section('ter', 'sajat')`-tal a `<main>` cikk-térköze nélkül fut (a 2026-os design-lapok saját
  szekciókkal adták a térközt); a fejléc/lábléc háttere a téma `--header-bg` / `--footer-bg` tokenje (2026: beégetett rgba).
- **Asztalon (≥1041 px) a szűrők VÍZSZINTES sávban a lap tetején** (a 2026-os CSS `display:contents`-szel teszi sávvá a panelt),
  **a térkép a lista MELLETT jobbra** (`#pkMapCol`, 440 px — a helye üresen fenntartva a 2. részig), mobilon felcsúszó szűrő- és
  térképlap. **A logó-csapda (2026):** a sáv legfelső sora a találatszám (`#pkCount`, nem kattintható); a JS a logó MÉRT
  méretéből adja a behúzását és magasságát, így a gombok a logó alatt kezdődnek.
- **Egy forrás:** a lekérdezés `App\Support\ProgramKereso` (kereső, napi nézet, „Most zajlik”, darabszámok, kiemeltek, lazítás);
  a szűrés címsora `App\Support\ProgramSzures` (a NYERS címsorból, mert a többes érték ismételt kulcs; kanonikus cím — a vezérlő
  erre irányít, a htmx-nek `HX-Push-Url`-ben adja). Egy találati sor: `ProgramSor`; a szöveg nyelv szerint és a 2026-os
  szövegszabályok (fullText, teaser, linkify: felirat = címke vagy domain): `ProgramSzoveg`. Vezérlő: `Publikus\ProgramokController`.
- **A fesztiválnap skálája EGY helyen: `Festival::scaledMinutes/scaledEnd/festivalMoment`** (a záró óra: Beállítások `day_cut_hour`).
- **A nap a címsorban** (`ProgramSzures::tenylegesNap`): nincs megadva → 2026-os kezdőállapot (`alapNap`: fesztivál alatt `most`,
  előtte a nyitónap, utána az utolsó programos nap; keresőszóval `mind`); `most` · `mind` · dátum. Lapozás NINCS (2026-ban sem).
- **htmx (ezt ne bontsd meg):** az űrlap NEM cserélődik (gépelés, nyitott legördülő, görgetés megmarad). A fő csere `#pkResults`
  (`hx-select`); minden más változó rész id szerint, `hx-swap-oob`-bal (`#pkActive`, `#pkHighlight`, `#pkCount`, `#pkUtilTotal`,
  `#pkSheetN`, `#pkApplyN`, a jelvényes gombok, a csoport-számlálók, a lista sorai `pk-o-<venue|cat>-<slug>`). **A térkép helyei
  (`#pkMapCol`, `#pkMapSheetIn`) egyik csere célpontjai sem.** A „vissza” gomb TELJES újratöltés (`historyCacheSize:0` +
  `refreshOnHistoryMiss`, a keret `<meta name="htmx-config">`-ja) — nincs `hx-history-elt`.
- **Kliens:** `public/js/programkereso.js` (Alpine nélkül): az űrlap-állapot kezelése (nap újbóli megnyomása → `mind`; „Most” ⇄
  napszak; gépelés → `mind`, kiürítés → `data-alapnap`; a szűrő-címke az ŰRLAPOT állítja), a gombok azonnali kijelölése, és a
  2026-os `script.js` elrendezési blokkjai betűre (felcsúszó lapok, legördülők bezárása, `--pk-vv`, mobil eszközsávok, ragadó
  panelfej, beúszó sáv, `syncStickyTop` a logó mérésével). ⚠ A nap-gomb kattintás-kezelője a rádió saját kattintását NE kezelje.
- **Felugró ablak:** `?program=<slug>` (+ az átmeneti `idopont`). A kártya `href`-je a program LAPJA; htmx-szel `HX-Target: pkModal`
  → a vezérlő CSAK az ablakot rajzolja. A négy gomb a 2026-os helyén: „Mutasd a térképen” (térkép-kör), „Naptárba” (naptár-kör),
  „Mentés” (kedvencek-kör) addig `disabled`; a „Megosztás” működik. A sorok szíve (`pk-save`) is `disabled` a kedvencek-körig.
- **Napi kiemelés:** `program_highlights` (`ProgramHighlight`, `RowRestrictedChild`; policy: minden tiltva, a kezelése az admin
  program-lapjának „Napi kiemelés” gombja, `canApprovePrograms`). A sáv a közös csúszkán (`partials/rail` + `rail.js` + `rail.css`).
- **Napszak SQL-ben** (`ProgramKereso::napszakSzures`): kezdés szerint 12:00/18:00, a vágás előtti este; az „egész nap nyitva”
  mindig átmegy (a +5 óra a meghajtó szerint: MySQL `ADDTIME`, SQLite `time()`).
- **A publikus lapok a `bekuldo` őrre állnak át** (`App\Http\Middleware\PublikusOr`): különben egy belépett kategóriagazda a
  nyilvános keresőben is csak a saját kategóriáit látná (4. pont). ⚠ Tesztben a belépést `actingAs($u, 'web')`-bel add meg.
- **Szövegek:** `LapSablon::SABLONOK['programok']` (a „programok” rendszerlapot a `forgatag:lap-szovegek` hozza létre:
  `LapSablon::UJ_RENDSZERLAPOK`). Ami 2026-ban szerkeszthető volt (`data-hs="programs_*"`), az ugyanazzal a kulccsal itt; a többi
  (a 2026-os `T` szövegek: csoportcímek, jelzések, „találat”, „program felel meg”) `lang/*/publikus.php` `pk_*`.
- **A napi nézet és a program lapja** (`programok.css` + a 2026-os stíluslap a kártyákhoz): ⚠ a 2026-os `DailyProgramView` /
  `ProgramDetailView` mellé téve még NINCS összevetve (2. rész).
- **Tesztadat:** `forgatag:program-teszt-csomag` (FEJLESZTŐGÉPEN, a mentésből → `database/import/programok-2026-teszt.json`) és
  `forgatag:program-teszt-import` (telepítés, egyszer; jelölés: `storage/app/import-2026/programok-teszt.json`). `ProgramTesztImport`.
  A `ProgramItem` „Programok 2026”-őre a TESZT-programot (`is_test`) átengedi. A helyszín nélküli (a 2027-es listában nem szereplő
  helyszínű) program NEM jön, és a borítója törlődik (`ProgramTesztImport::boritokTorlese`, tulajdonosi döntés 2026-10-30).
- Tesztek: `tests/Feature/ProgramkeresoTest.php` (19). ⚠ SQLite-on futnak: az ékezet-független keresést (MySQL
  `utf8mb4_unicode_ci`) csak böngészőben lehet mérni. ⚠ A `withHeaders` a következő kérésre is megmarad (`flushHeaders()`).

**Mozgás- és dekor-réteg — kész helyben (2026-11-02, PROMPT-13).** EGY réteg minden publikus lapon; a lapok nem írnak saját mozgás-kódot.
- **Fájlok:** `public/js/mozgas.js` (a keretben, `defer`) — felúszás + szórt firkák; `public/js/rolunk.js` — a Rólunk fonala (lapspecifikus);
  a CSS a `publikus.css` „MOZGÁS- ÉS DEKOR-RÉTEG” részében. Forrás: a 2026-os `rolunk/script.js`, `layouts/Base.astro`, `lib/decor.ts` (betűre).
- **Felúszás:** `.reveal` → `.in` (szakaszok) és a kártyák automatikus felúszása (a 2026-os Base-lista: `.pc, .taxon-card, .sponsor-card, .rail-row, .prog-card`
  + ideiglenesen `.pk-napi .pk-card`), EGY IntersectionObserverrel, görgetés-figyelő nélkül. A rejtés CSAK ha a `<html>` „mozgas” osztályt
  kapott — a keret `<head>`-je teszi ki, ha nincs „kevesebb mozgás” és a téma nem „Minimális”. ⚠ Kártyánál a `.reveal-in` átmenete
  `!important` (a kártya saját átmenete különben elnyomja), a végén a JS leveszi az osztályt.
- **Szórt firkák:** `<div … data-decor="ambient" data-szoras="oldal">` + `{!! Theme::motifSprite() !!}` a lapon: a 12 motívum EGYSZER
  (`<symbol id="fgm-N">`), a firkák `<use href="#fgm-N">`-nal hivatkoznak; a réteg EGY írással töltődik; újraszórás csak szélesség-változásra.
  A téma szabályai (`ThemeCss`: `[data-decor]` sűrűség/zóna/lebegés) erre a jelölésre hatnak — **új dekor-elem csak ezzel a jelöléssel készülhet.**
- **Motívumok: 12 hely** (`Theme::MOTIF_SLOTS`, tulajdonosi döntés 2026-11-02); a kitöltés `var(--doodle-…)`, hogy a firka-színek hassanak.
- Tesztek: `tests/Feature/MozgasDekorTest.php` (minden laptípus megkapja; minden kapcsoló valódi szabályt ad; „Minimális”/„kevesebb mozgás”;
  közös készlet; Rólunk-jelölés; a 6 → 12 migráció).

**Kezdőlap — kész helyben (2026-11-04, PROMPT-14).** `/` és `/ro` → `Publikus\KezdolapController` → `resources/views/kezdolap.blade.php`.
🔴 **A JELÖLÉS ÉS A CSS A 2026-OS, BETŰRE (2/e)** — a 2026-os élő lap mellé téve szakaszonként mérve (1024 és 375 px).
- **Fájlok:** `kezdolap.css` = a 2026-os `home-v7/style.css` másolata (a gépies eltérések a fejében és „2027:”-tel jelölve; a 13. pont a
  fesztivál előtti nyitókép); `kezdolap-szerver.css` = CSAK a 2027-es keret/kiszolgálás miatti kiegészítés (a fejléc `.wrap`-ja, a
  törzs `line-height:normal`, a `.kep-kitolt` képek, a /hirek kártya flexének semlegesítése, a z-index a közös skálán);
  `galeria.css`, `video.css`, `tamogatok.css`, `kezdolap-kartyak.css` = a 2026-os `lib/*.ts` CSS-sablonjainak kiírt szövege (a fény-
  paletta a téma firka-színeiből). JS: `kezdolap.js` (a `home-v7/script.js` átirata), `galeria.js`, `video.js` (a `lib/gallery`,
  `lib/video` szkriptje), a partner-sáv léptetése a `rail.js`-ben (`data-autoscroll`, a `partials/rail` `$auto` paramétere).
- ⚠ **A CSS-ek BETÖLTÉSI SORRENDJE a 2026-osé** (landing → galéria → csúszka → videó → kártya-fény → támogatók → szerver): az azonos
  erősségű szabályok közül a későbbi nyer (pl. a `.railnav` 16 px-e a landing 4 px-e fölött). Ne rendezd át.
- **Adat EGY helyen: `App\Support\Kezdolap`** — `allapot()` (Beállítások `public.home_state`: `fesztival` | `utana`; ismeretlen → hiba),
  `visszaszamlaloCel()` (nyitónap + `public.countdown_time`, a fesztivál időzónájával), `REJTETT_SZEKCIOK` (románul a hírek),
  `szam()` (a „számokban” értéke: a vezető szám + utótag; nem szám → hiba), `hirek()`, `videok()` (a Videó archívum lap ELSŐ videós
  blokkja), `galeriak()` / `galeriaAdat()` (a képlista KÜLÖN kérés: `galeria-adat.json`), `partnerek()` (a legutóbbi év, a „Szervez…”
  szint és a két szervező neve nélkül), `kepUrl()` (Glide, webp, a megjelenés méretén).
- **Szövegek:** `LapSablon::SABLONOK['home']` (a 2026-os `data-hs`/`data-img` kulcsnevekkel — a 2026-os tartalom ezekre jött át).
- **Képek:** az első dia `<picture>` + két `preload` (telefon: 750×1400 vágva; asztal: 1920 széles); a 2–5. dia `data-kep`/`data-kep-mobil`,
  a `kezdolap.js` a `load` után teszi be; minden más `<img loading="lazy">` a 2026-os háttérkép helyén (`.kep-kitolt`, ugyanúgy kitöltve).
  ⚠ Lusta képnek legyen MÉRETES doboza: a 2026-os CSS `width:auto`-ja a be nem töltött képnek 0×0-t ad, és az ilyen lusta kép soha
  nem töltődik be (a szervezői logók ezért nem lusták).
- **Firkák:** a rétegek `[data-decor]` jelölést kaptak (hero / ambient) → a téma kapcsolói hatnak; a motívum a közös készletből (`<use>`).
- Tesztek: `tests/Feature/KezdolapTest.php` (12: állapot oda-vissza, szerkeszthető cím/szám, a négy kivezetett elem, román, partner-szűrés,
  galéria-adat, aftermovie-forrás, képméretek és lusta betöltés, nincs Filament-CSS).
- 🔴 **A firka a `<use>`-zal: a keret viewBox-a „0 0 sz m”, NEM a motívum sajátja** (különben a rajz a kereten kívül esik — 2026-11-04-ig
  egy szórt firka sem látszott). **Dekort KIRAJZOLÁS szerint mérj** (a `<use>` getBBox-a a keret viewBox-án belül), ne elemszám szerint.

**Base-lapok — kész helyben (2026-11-04, PROMPT-15):** `/helyszinek`, `/helyszin/<slug>`, `/kategoriak`, `/kategoria/<slug>`, `/terkep`
(`Publikus\TaxonController` → `resources/views/taxon/*`), `/nap/<dátum>` és `/nap/allando`, `/program/<slug>` (`ProgramokController`).
🔴 **A 2026-os Base.astro lapjai BETŰRE (2/e)** — a 2026-os élő lap mellé téve mérve.
- **Stílus:** `alap.css` = a 2026-os `global.css` (gépies eltérések a fejében); `alap-szerver.css` = CSAK a 2027-es kiegészítés (a böngésző
  címsor-/bekezdés-margójának visszaállítása `:where(main)`-nel — a 2026-os lapokon az élt —, a tiltott szív, a 2026-os `LINKIFY_CSS`, az
  `article.css` két hiányzó szabálya, a térképszám-jelvény); `programlap.css` = a `ProgramDetailView` `<style>`-ja; `terkep-lap.css` = a
  programkereső CSS-éből a térképhez kellő szabályok (a teljes `programkereso.css` itt nem tölthető: asztalon a térképet a szűrőrácsba rendezi).
  A közös betöltés: `partials/alap-fej` (alap.css + alap-szerver.css) — a listák, a program lapja, a `/terkep`.
- 🔴 **PROGRAMLISTA — TULAJDONOSI SZABÁLY (2026-11-04): BÁRHOL listázunk programot, a PROGRAMKERESŐ sablonja listázza — nem hasonló,
  hanem UGYANAZ a kód.** Lánc: `programok/_napok` (nap → napszak) → `_csoportok` → `_kartyak`. A kereső (`_eredmeny`) és a közös
  listalap (`programok/lista`: napi nézet, kategória-, helyszínlap — jobb oldali hasáb nélkül) egyaránt ezt hívja. **MINDEN a keresőbe
  vezet vissza:** a listalapon fent és lent `pk-vissza` gomb a lap szűrésére (`$kereso` = `ProgramSzures`), a sor a kereső felugró
  ablakára (`?…&program=<slug>&idopont=<id>`), a program lapjának morzsája és kategóriái a keresőbe. Kategórialistára / más
  kategória- vagy helyszínlapra listáról NEM linkelünk. **A képhely MINDIG ott van:** fotó nélkül `.thumb.pk-noimg` + `.pc-doodle`
  (az Arculat „Fotó nélküli kártyákon” kapcsolója erre hat — a keresőben is). A 2026-os `ProgramCard` (`partials/programkartya`),
  az `alap.js` és a `napi.js` kivezetve. `App\Support\ProgramKartya` maradéka: `rovidNap`, `helyszinMegj`, `idopontok`, `extrak`, `abc`.
- **JS:** `programlap.js` (megosztás). A felúszás a `mozgas.js`-é. A szív és a „Naptárba” a saját körükig `disabled`.
- **A `/terkep` (tulajdonosi döntés, 2026-11-04):** a programkereső rajzolt térképe (`programok/_terkep`) `$mod = 'lap'`-pal → a `terkep.js`
  `LAP` ága: kattintásra a helyszín lapja, `?helyszin=` kiemelés. `Terkep::jeloloje()` = a helyszínlap térképszáma (saját vagy a szülőé).
  ⚠ A rajzok `public/terkeprajz/` alatt — **`public/` alá ne kerüljön olyan mappa, aminek a neve egy publikus útvonal** (a webszerver a
  mappát szolgálja ki: `/terkep` → 301).
- **Helyszín-adat:** `HelyszinTerkepImport` (csomag: `database/import/helyszin-terkep-2026.json` — név, román név, cím, szülő, térkép): a
  `POTLANDO` 8 helyszín létrehozása, a román név/cím és a térkép CSAK az üresbe; a `ProgramTesztImport` egyszeri pótló lépése
  (`JELOLES_POTLAS`) a 8 helyszín programjait hozza — ha a tesztadatot törölték, semmit.
- Tesztek: `tests/Feature/HelyszinKategoriaTest.php` (a listaszabály: `test_minden_programlista_a_kereso_soraival_es_a_keresobe_visz`).

**Maradék lapok, 1. rész — kész, élesben (2026-11-14, PROMPT-17):** `/fesztivalrend`, `/kezmuvesek` (rendszerlap-sablon: `oldal/<slug>`,
`OldalController`). 🔴 **A 2026-os jelölés és CSS BETŰRE (2/e)** — a 2026-os élő lap mellé téve pixelre mérve. A „Csapat” lap NINCS (nem volt 2026-os lapja).
- **Recept (a 2. rész is így):** stílus = a 2026-os stíluslap másolata gépies eltérésekkel a fejében („2027:”), a keret miatti kiegészítés
  külön `-szerver.css`; a szkript átirat, a felúszás a közös `.reveal`, a firkák a téma motívumaiból (`Theme::motifSprite()` a lapon, a réteg
  `[data-decor]` jelöléssel); MINDEN látható szöveg `LapSablon`-kulcs (a 2026-os `data-hs` kulcsnév megmarad), a román alapszöveg a 2026-os
  román szöveg. Sok szövegnél a kulcsokat gépiesen, a 2026-os HU és RO törzsből párhuzamosan húzd ki (a fesztiválrend 103 kulcsa így készült).
- **Próba:** `tests/Feature/MaradekLapokTest.php` — a sablon és a leírás kulcsai pontosan egyeznek (holt kulcs sincs), és minden szöveg
  kicserélve (HU/RO) nem marad változatlan szó. Új lap → a `LAPOK` listába.
- **Kézművesek:** `craftspeople` (`Craftsperson`, `CraftspersonPolicy` = ContentPolicy), admin: Tartalom → Kézművesek
  (`CraftspersonResource`). Lap-adat EGY helyen: `App\Support\Kezmuvesek` (bekezdések, 170 karakteres kivonat, képméretek). Behozatal:
  `forgatag:kezmuves-csomag` (fejlesztőgép) → `database/import/kezmuvesek-2026.json` → `forgatag:kezmuves-import` (telepítés, csak üres táblába).
- **Közös függőleges görgető:** `partials/vrail` + `vrail.css` + `vrail.js` (a 2026-os `lib/rail` VSCROLL betűre).

**Maradék lapok, 2. rész — kész helyben (2026-11-15, PROMPT-17):** `/galeria`, `/videoarchivum`, `/tamogatok` (rendszerlap-sablon, `oldal/<slug>`).
Ugyanaz a recept; a 2026-os élő lap mellé téve pixelre mérve. Adat EGY helyen: `App\Support\MediaLapok` (`galeriaEvek`, `videoSavok`,
`tamogatoSzintek`). **A kezdőlappal közös darabok EGY helyen** (a kezdőlap is ezeket hívja): `MediaLapok::videoKartya` (2026: videoArchiveCard),
`MediaLapok::tamogatoCsempe` (sponsorTile), `partials/video-ablak` (VIDEO_LIGHTBOX_HTML), `partials/galeria-ablak`, `Kezdolap::FENYEK` (GLOW_PALETTE).
- **Videó archívum:** a három sáv a lap videós blokkjainak SORRENDJÉBŐL (`MediaLapok::SAVOK`: horgony, kinézet, irány, a cím két kulcsa); a
  harmadik utáni blokk nem látszik → piros figyelmeztetés a nyitólapon (`Figyelmeztetesek`, `MediaLapok::tobbletBlokkok`). A nyitókép „szél”
  firkái: `videoarchivum.js` (2026: lib/decor), `.drift.decor` a `[data-decor="hero"]` rétegben.
- **Támogatók:** a legutóbbi év, az év szintjei szerint; csempeméret a nem üres szint helyéből (is-xl/lg/md/sm), logó-doboz `MediaLapok::LOGO_DOBOZ`.
- **Túl nagy kép (`Media::tulNagy()`, > `MediatarImport::MAX_MEGAPIXEL`):** méretváltozat nem készül → a használó a tartalékát mutatja
  (a támogatói csempe a nevet). Új képhasználatnál ezt kérdezd, ne adj ki üres dobozt.

**Térkép-szerkesztő — kész helyben (2026-11-16, PROMPT-18):** `/admin/terkep-szerkeszto` (`App\Filament\Pages\TerkepSzerkeszto`), menü:
Tartalom → Térkép-szerkesztő (tulajdonosi döntés, 2026-11-16 — nincs új menüpont/csoport). Jog: `UserRole::canEditVenues` (szuperadmin,
koordinátor); az arculat-szerkesztő NEM — a Livewire-mentés is megkérdezi (`abort_unless`), nem csak a lap.
- **Felület:** a 2026-os `MapEditorView` (oldalsáv: fülek, MINDEN helyszín szülő → termei, a teendő kiemelve; kiválasztott jelölő: sorszám,
  rövid név, „a térképen” ⇄ „a szélén” + 8 irány; nagyítás; felvillanás; helyi vázlat a böngészőben). Kliens: `public/js/terkep-szerkeszto.js`
  + `public/css/terkep-szerkeszto.css` (az ADMIN színeivel — a publikus téma itt nincs betöltve). A Directus-belépés kódja NEM jött át: a mentés
  a panel munkamenetén megy (`$wire.mentes`) — a 2026-os 401 itt szerkezetileg nem létezik.
- **Húzás:** Pointer Events, bővítmény NÉLKÜL; a koordináta a rajzon ülő 0–100-as SVG-rétegből (`.me-hit`) `getScreenCTM().inverse()`-szel.
  A rajz körüli **szegélyre** ejtve = a térkép SZÉLÉRE kerül, az ejtés irányával. Érintésnél a listában a függőleges mozdulat görget, a
  vízszintes húz; telefonon (egymás alatt a lista és a térkép) **koppintás a helyszínre → koppintás a térképre** helyez el.
- **Író-út EGY helyen: `App\Support\TerkepMentes`** — három érvényes állapot (térképen: zóna + x/y · szélén: zóna + irány, x/y nincs ·
  levéve: minden üres), minden-vagy-semmi tranzakció, emberi hibaszöveg. Minden mentés kitölti a `venues.map_set_at`-et: a telepítés
  2026-os behozatala (`HelyszinTerkepImport`) ehhez a helyszínhez már nem nyúl (a LEVETTET sem teszi vissza).
- **A szélső jelvény elhelyezése EGY helyen:** `public/js/terkep-szel.js` (`fgPlaceOffmap`, a 2026-os lib/offmap) — a publikus térkép
  (`terkep.js` előtt betöltve) és a szerkesztő is ezt hívja.
- Tesztek: `tests/Feature/TerkepSzerkesztoTest.php` (jog szerepkörönként, a három állapot + a publikus térkép adata, minden-vagy-semmi,
  a behozatal nem írja felül).
- **Átlépés a Helyszínek lapjáról:** `?helyszin=<id>` → a szerkesztő ezt a helyszínt választja ki, a listában megkeresi, és ha a térképen
  van, a jó fülön felvillantja (`terkep-szerkeszto.js` vége).

**Helyszínek és kategóriák az adminban — kész helyben (2026-11-23, PROMPT-23).** Menü: Tartalom → Helyszínek / Kategóriák (nincs új főmenüpont).
- **Helyszínek: `App\Filament\Pages\Helyszinek`** (`/admin/helyszinek`) — SAJÁT fa a menü mintájára (`menuk*` nézet + `menu-szerkeszto.css`
  közös `fgm-` osztályai, a helyszín-specifikus rész `helyszin-szerkeszto.css`, `fgh-`). **Író-út EGY helyen: `App\Support\HelyszinFa`**
  (`save` a teljes fára, `move` a nyilakra: beljebb = a fölötte álló főhelyszín terme, kijjebb = önálló; `MAX_DEPTH = 2`; hiányos/hibás fát
  nem ír ki félig). ⚠ **A testvérek sorrendje ÁBÉCÉ** (`ProgramKartya::abc`, mint minden publikus lista és az űrlap) — a fa CSAK a
  `parent_id`-t írja; sorrend-mező nincs (holt adat lenne). Átnézés: `adatok()` (programszám a sor-szintű szűkítés nélkül, teszt külön, a
  termeié a szülőn; térkép-állapot — `Venue::vanPozicio`, a terem a szülőéét kapja, mint `Terkep::jeloloje`; román név) + `?szuro=`
  (`program-nelkul` · `pozicio-nelkul` · `roman-nelkul`) és `?q=` — szűrve lapos lista, NEM rendezhető (a mentés a teljes fát várja).
- **Kategóriák: `App\Filament\Resources\Categories\CategoryResource`** (`/admin/kategoriak`): `reorderable('sort')` (a sorrend a kereső
  szűrőjében és a beküldő űrlap választójában számít; a publikus `/kategoriak` ábécés). Az extra mezők jelzése: `CategoryResource::extraLeiras`
  ← `Category::extraFields()` ← `SubmissionForm::extraFieldsFor` (egy forrás). **Törlés EGY helyen: `CategoryResource::torles()`** (lista +
  szerkesztőlap) → `Category::torlesSzoveg()`/`torlesHatasa()` (sor-szintű szűkítés nélkül: elsődleges, közzétett, teszt, további kategória,
  programgazdák, kategóriagazdák). Utána: `Figyelmeztetesek` „N program kategória nélkül van” (teszt nélkül) + a Programok lista
  „Kategória nélkül” szűrője.
- **A slug létrehozás után nem írható át** (a kategóriánál az extra mezők kulcsa, a helyszínnél a térkép-behozatalé és a linkeké): a névből
  készül (`ujSlug`, ütközésnél `-2`), a lap kiírja. Azonos név nem vehető fel.
- **Törlés-őr a helyszínen:** `Venue::torlesAkadaly()` (programja vagy terme van → nem törölhető, emberi ok) — policy (`Response::deny`) ÉS
  modell (`deleting`). A felület a modális ablakban mondja ki az okot, Törlés gomb nélkül (telefonon a szürke gomb súgója nem látszana).
- **Jog:** `VenuePolicy` (`canEditVenues`), `CategoryPolicy` (új: `UserRole::canManageCategories`) — szuperadmin, koordinátor. Kategóriagazda
  és minden más szerepkör 403 (közvetlen címmel is).
- **`HelyszinTerkepImport` 1–2. lépése EGYSZERI** (`settings.helyszin_potlas` jelölés) — mióta a helyszín az adminban törölhető/átírható,
  a telepítés nem hozhat vissza törölt pótolt helyszínt, és nem töltheti újra a kiürített román nevet.
- Tesztek: `tests/Feature/HelyszinKategoriaAdminTest.php` (19: jog mind a 8 szerepkörrel adat-szolgáltatóval, fa + nyilak + 2 szint, új
  helyszín → beküldő űrlap, átnézés számai, törlés-őr, egyszeri pótlás, új kategória → választó, extra mezők, törlés árvásít + figyelmeztetés,
  sorrend, slug).

**Fordítási lánc (HU → RO) — kész helyben (2026-11-18, PROMPT-19).** Döntések: 5. pont. A 2026-os `tooling/translate.mjs` átirata.
- **Futtató EGY helyen: `App\Services\Forditas\GepiForditas`** — hatókör: a program címe/leírása/jegyinfója (`TranslatableField`),
  `ProgramStatus::translatableValues()` állapotban (a vázlaton is). Csak a `program_item_translations`-t írja. Négy garancia: zár
  (`Cache::lock`) · üres futásnál API-hívás NINCS (a gépet meg sem szólítja) · kulcs nélkül `nincs_kulcs`, nem törik · hibánál az adott
  csomagból semmi nem íródik, a hiba látszik. A változatlant nem fordítja újra (`source_text_hash` = sha256 a levágott szövegből,
  a 2026-ossal azonos — a behozott 2026-os sorok naprakésznek számítanak).
- **Indítás:** (1) `ProgramItem` `created`/`updated` → `GepiForditas::utemez` → nevesített `defer()` (a válasz UTÁN; egy kérés = egy
  futás; parancssorban NEM ütemez — a telepítés behozatalai ne fordítsanak); (2) `forgatag:forditas` (cPanel cron; `--proba`, `--limit`);
  (3) Beállítások → Gépi fordítás → „Futtatás most”. A telepítés `--proba`-t futtat (a naplóba a számok, API-hívás nélkül).
- **Elavulás:** a magyar mező változásakor a `updated` esemény az átnézett/jóváhagyott sort AZONNAL `outdated`-re teszi
  (`forrasValtozott`); a futás is ellenőrzi a lenyomatot. A gépi sort a gép újrafordítja.
- **Megjelenítés: `ProgramSzoveg::megjelenitheto`** — nem megy ki: `outdated`, üres, eltérő lenyomatú, és a JELZETT gépi sor
  (`check_note`: kiesett védett név, kötött alak, „Vâltoarei”, ő/ű, tényadat-gyanú) — ott a magyar látszik.
- **A gép: `Forditogep` interfész** → `ClaudeForditogep` (hivatalos `anthropic-ai/sdk`, a vendorban; strukturált JSON-válasz,
  gyorsítótárazott rendszerprompt; második hívás: tényadat-ellenőrzés MÁS modellel). Beállítás: `config/forditas.php` (.env:
  a kulcs `Titkok::ertek('anthropic_api_key')` — admin > `ANTHROPIC_API_KEY`; `FORDITAS_MODELL` = `claude-sonnet-5`, `FORDITAS_ELLENORZO_MODELL`, `FORDITAS_ELLENORZES`). Teszt: hamis gép.
- **Nyelvi szabályok EGY helyen: `App\Support\Forditas\VedettNevek`** (prompt + utólagos ellenőrzés). A listák: Beállítások →
  „Gépi fordítás” (`settings.translation`: `terms`, `bound`); a ragozás (Vâltoarea/Vâltoare/Vâltorii) a kódban. Az ő/ű-ellenőrzés a
  védett neveket előbb kiveszi (Csicsergő, Szűcsök Bástyája magyarul marad).
- **Kézi fordítás: `KeziForditas::ment`** (egy író-út; kézzel írt szöveg nem lehet „gépi”; az „Elavult” csak érintetlen szövegen
  maradhat; emberi státusz = friss lenyomat, a jelzés törlődik; üresre törölve = a sor törlődik). Felület: a program lapján „Román
  fordítás” gomb + „Román fordítás” szakasz (mezőnként magyar | román, az elavult pirosan keretezve). Jog: `UserRole::canTranslate`
  (szuperadmin, koordinátor, fordító — a kategóriagazda NEM). A fordító a programlistán a saját munkasorán nyit.
- **Kötelező ellensúly:** programlista „⚠ Elavult fordítás” fül (piros számláló, a közzétett programé is) + „Átnézendő fordítás” fül;
  a nyitólap `Figyelmeztetesek`: elavult darabszám, a legutóbbi futás hibája, kikapcsolt gép. Az utolsó futás jelentése: `settings`
  `translation_run` sora (a Beállításokban kiírva) + `storage/logs` „FORDÍTÁS:” sor (API-hívás száma, token, becsült USD).
- Tesztek: `tests/Feature/ForditasTest.php` (15).

**Titkos beállítások — kész helyben (2026-11-18).** API-kulcs most; reCAPTCHA, SMTP-jelszó később — UGYANEZZEL.
- **EGY helyen: `App\Support\Titkok`** (`KULCSOK`: felirat, súgó, a .env-tartalék CONFIG-kulcsa — nem `env()`, az a gyorsítótárazott
  beállításnál üres). Tábla: `secret_settings` (`SecretSetting`: `encrypted` cast = Laravel titkosítás az APP_KEY-jel; a `value` rejtett,
  tömbbe/JSON-ba nem kerül; `SecretSettingPolicy` = minden tiltva). **Új titok = új sor a `KULCSOK`-ban**, a felhasználás helyén
  `Titkok::ertek('kulcs')` — a config-ot közvetlenül ne olvasd.
- **Jog: `UserRole::canManageSecrets`** = CSAK szuperadmin (a `Titkok::beallit/torol` is ellenőrzi, nem csak a felület).
- **Írható, de nem olvasható:** a felület (Beállítások → „Titkos beállítások”, csak szuperadminnak látszik; nem a `BLOKKOK` része) csak
  `Titkok::allapot()`-ot kap: be van-e állítva, honnan, ki/mikor cserélte. Megadás/csere: felugró ablak üres jelszómezővel; törlés.
  Az érték nem kerül naplóba (csak a tény: „TITOK: … cserélve (név)”).
- **Elsőbbség: ADMIN > .env** (a fájlhoz nem férő kolléga is cserélhet); a felület kiírja, melyik él. Visszafejthetetlen tárolt érték
  (megváltozott APP_KEY) → piros jelzés + `ertek()` HIBÁT dob, NEM esik vissza csendben a .env-re.
- ⚠ **A mentés titok:** a titkosított érték a mentésbe is bekerül; az APP_KEY-jel együtt visszafejthető (ALLAPOT.md).
- Tesztek: `tests/Feature/TitkokTest.php` (6).

**Jelentkező űrlapok: Családi Olimpia + önkéntes — kész helyben (2026-11-18, PROMPT-20).** `/olimpia`, `/onkentes` (csak magyar,
BELÉPÉS NÉLKÜL; a beküldő lapok keretében: `bekuldes.layout` + `jelentkezes.css`). A szabadulószoba nem épült meg (tulajdonosi döntés).
- **Közös védelem EGY helyen:** `App\Support\PublikusUrlap` (méz-bödön `website` → látszólagos siker, nincs mentés; a lap szövegei) ·
  `throttle:jelentkezes` (IP + űrlap, 15 perc / 5 — `AppServiceProvider`) · a vezérlő ELSŐ lépése a nyitva/zárva (403). Új publikus űrlap = ugyanez.
- **Beállítások:** `olympics` és `volunteer` blokk (`Olimpia`, `Onkentes` olvassa). A koordinátori cím tárolása a meglévő `notifications.topics.<téma>`
  (egy forrás), de a mezője a saját blokkban ül (`NotificationTopic::blokk()`; az Értesítések blokk kihagyja). Üresen piros (lap + nyitólap).
  ⚠ **Az önkéntes-napok SAJÁT lista** (`volunteer.days`: dátum + megjegyzés) — NEM a programnapok (`Festival::days`).
- **Olimpia — a színfoglalás az ADATBÁZISÉ:** `olympics_teams` egyedi kulcs (year, color_key). `App\Services\OlimpiaJelentkezes`: az ELVITT színt
  szándékosan NEM ellenőrzi előre (a beszúrás `UniqueConstraintViolationException`-je → 409 + friss lista, `_szinek`/`_kapacitas` partial — ugyanaz
  rajzolja az első betöltést). Kapacitás: a számolás + beszúrás `Cache::lock` alatt; utána `helyreTesz()` (csak LEFOKOZ, a `status_manual`-hoz nem
  nyúl). Visszalépés → `OlympicsTeam::saving` üríti a `color_key`-t. A szín KULCSA a Beállításokban rejtett mező (átnevezéskor megmarad).
- **Önkéntes — kiskorúak adatai:** `App\Services\OnkentesJelentkezes`: a dokumentum a `local` (zárt) lemezre, `onkentesek/<év>/<véletlen>.<ext>`,
  a típus `finfo`-val a TARTALOMBÓL (a `getMimeType()` tesztben a kiterjesztésből mondana — ne arra építs). Admin-letöltés:
  `Admin\OnkentesFajlController` (panel-útvonal + policy, más szerepkörnek 404). Törléskor a fájlok is törlődnek. A levélbe egészségügyi adat nem kerül.
- **Admin:** „Jelentkezések” menücsoport (`NavigationGroup::Jelentkezesek`): `Olimpia\OlympicsTeamResource`, `Onkentesek\VolunteerApplicationResource`.
  Új csapat/jelentkezés CSAK az űrlapról. Jog: `UserRole::canManageOlympics` / `canManageVolunteers`.
- **Szövegek:** `LapSablon::SABLONOK['olimpia'|'onkentes']` (szűrt HTML, `{datum}`/`{max}`/`{idoszak}` a Beállításokból); a nyilatkozatok
  (`Olimpia::NYILATKOZAT`, `Onkentes::HOZZAJARULAS`) a kódban, SZÓ SZERINT a 2026-osból, és a rekordon is (bizonyíték) — ne fogalmazd át.
- Tesztek: `tests/Feature/OlimpiaOnkentesTest.php` (30).

**Kedvencek és naptár-export — kész helyben (2026-11-19, PROMPT-21).** Tulajdonosi döntés: a kedvencek kellenek; belépés és személyes adat NINCS.
- 🔴 **A SZÍV SEMLEGESEN ÉRKEZIK.** A lap forrásában soha nincs látogatói adat (mi van megjelölve, a lista kulcsa): a lapok gyorsítótárazhatók,
  és egy gyorsítótárazott lap különben valaki MÁS szíveit mutatná. Szív = bármely `[data-save="<program-id>"]` gomb, `aria-pressed="false"`-szal,
  `disabled` nélkül (kártya: `programok/_kartyak`, felugró ablak „Mentés”, program lapja `.fav-btn`); a jelölést a **`public/js/kedvencek.js`**
  teszi rá betöltéskor ÉS minden htmx-csere után (`htmx:afterSettle`/`htmx:load`), a kattintás a dokumentumon ül. Teszt őrzi (`KedvencekTest`).
- **Tárolás:** böngésző (`fg-kedvencek`, `fg-kedvenc-lista` = a kulcs, `fg-kedvenc-ops` = a fel nem ment műveletek) + szerver
  (`favorite_lists`: 32 hexa kulcs + program-id-k, `FavoriteList`, policy: minden tiltva). **Író-út EGY helyen: `App\Support\Kedvencek`.**
  A kliens MŰVELETEKET küld (`[[id, true|false]]`), nem a teljes listát — két eszköz nem írja felül egymást; zárolt sor, tranzakció; max 300.
  Végpont: `KedvencListaController` (`/kedvencek-api/lista`, nyelvtől független, CSRF nélkül — `bootstrap/app.php`; korlát: `throttle:kedvencek`
  300/perc/IP, új lista `kedvencek-uj` 30/10 perc — tág, mert egy fesztivál-wifi mögött sok látogató ül egy IP-n). Nem létező kulcs: 404 → a
  kliens a helyi listát új listaként (új linkkel) tölti fel — semmi nem vész el. Hiba → értesítés (néma hiba tilos), a művelet a sorban vár.
- **A LINK (`/kedvencek?lista=<kulcs>`) az egyetlen út vissza a listához:** az első szívnél a lap alján értesítés a linkkel + másolással; a
  „Kedvenc programjaim” lapon a lista FÖLÖTT. Megnyitáskor a link listája lesz az eszközé, a helyi tételek beleolvadnak (`fgKedvenc.megnyit`).
- **A lap:** `oldal/kedvencek` (rendszerlap-sablon, `noindex` — `@section('robots')`), a 2026-os `kedvenceim/body.html` jelölése; CSS: `kedvencek.css`
  (a 2026-os másolata — a kivezetett e-mailes ablak `.fg-auth*` szabályai nélkül) + `programkereso.css` + `kedvencek-szerver.css`; JS:
  `kedvencek-lap.js`. A kártyákat a szerver rajzolja a látogató listájából (`/kedvencek/kartyak?p=…` → `kedvencek/_lista`, a kereső `_kartyak`
  sablonjával, `kedvenc: true` + átfedés-jelzés). A felugró ablak a keresőé, `X-Kedvencek: 1` fejléccel kérve (`$kedvencLap`: címsor nem változik,
  „Mentés” rejtett — 2026 ugyanígy). Szövegek: `LapSablon::SABLONOK['kedvencek']` (a 2026-os `fav_*` kulcsok; a `fav_locked_*`/`auth_*` → `fav_link_*`),
  a rövid feliratok `lang/*/publikus.php` `kv_*`, `cal_*`. A fejléc szíve (`fg-fav-btn` + `#favDot`) a 2026-os SiteHeader-ből.
- **Naptár: `App\Support\Naptar`** — a fájl a SZERVEREN készül (`/program/<slug>.ics`, `?idopont=` = csak az az egy; `/kedvencek/naptar.ics?p=…`),
  mert az iOS csak valódi https-címet ad át a Naptárnak. 🔴 **A valódi pillanat:** a `ProgramSor` skálájából (≥ 1440 perc = másnap), falióra-időre
  visszaváltva, a fesztivál időzónájából UTC-be (a 23:00–00:30 MÁSNAP 00:30-kor ér véget). Vég nélkül 1 óra + jelzés. A választólista
  (Google · Outlook · M365 · Yahoo · Apple/.ics): `public/js/naptar.js` + `naptar.css` (a 2026-os calendar-menu), a gomb `data-naptar` adata
  (`Naptar::gombAdat`) — a böngészőben nincs időzóna-számolás. Lemondott program: nincs gomb, a fájl 404.
- Tesztek: `tests/Feature/KedvencekTest.php` (8).

### Adósságok — nyilvántartva, később szabályt sértenének (tulajdonosi rögzítés, 2026-10-12)

1. ~~**`public/css/tema.css` IDEIGLENES.**~~ **Törlesztve (2026-10-21):** a fájl törölve, minden lap a
   generált téma-CSS-ből dolgozik (lásd „Téma-alap”).
2. ~~**A beküldő űrlapról hiányzik a világos/sötét váltó.**~~ **Törlesztve (2026-10-21):** ◐ gomb a
   beküldő lapok fejlécében (kulcs: `forgatag-theme`, alap: sötét), a színek a téma `light` feléből.

### A tárhely mért adottságai és buktatói (próbatelepítés, 2026-10-12)

- **PHP:** a web a CloudLinux-féle 8.4.26-ot használja (fiókszintű „Select PHP Version”, `intl` be).
  A telepítési lépések az `ea-php84`-et (8.4.26, `intl` NINCS, `proc_open` tiltva) — oda nem kell.
  **MariaDB 10.6.27.** A Docker ezekre van pinnelve. A szerver LiteSpeed.
- **Bármilyen helyi változás a szerveri munkafán = inaktív Deploy gomb, vagy „could not contact the
  remote repository” az Update-nél** (félrevezető!). A git akkor is elutasít, ha a helyi módosítás
  betűre egyezik az érkezővel. Ezért: a cPanel által a `public/.htaccess`-be írt blokk betűre a
  tárolóban van; a `php.ini`, `.user.ini`, `.well-known`, `error_log` a `.gitignore`-ban.
  **A MultiPHP Managert erre az aldomainre NE használd** (beír a `.htaccess`-be).
- **A cPanel 0700-zal klónoz** → a `.cpanel.yml` minden telepítéskor 755/644-re állít.
- **A `.env` csak a `.gitignore`-t tartalmazó változat lehúzása UTÁN hozható létre** a szerveren.
- A gyökér `public_html/.htaccess` a létező fájlokat/mappákat átengedi → a `forgatag2027/.htaccess`
  (`Require all denied`, kivéve `public/`) kötelező. Mérve: `.env`, `vendor/`, `.git` → 403.
- A Deploy felülete „fut” állapotban ragadhat; a valóságot a `~/.cpanel/logs` napló mutatja.
- A `vendor/` és a Filament public-assetjei a tárolóban vannak (a szerveren `composer` nem fut).
- **A telepítő-PHP-ban (ea-php84) NINCS zip** (mérve 2026-10-28: `zip=0 gd=1`); a web PHP-jában (alt-php84,
  Select PHP Version) VAN. A `.cpanel.yml` ezért a médiatár-behozatalt az alt-php84-gyel futtatja, ha az tud zip-et.
  A cPanel Deploy felülete ilyenkor is „fut”-ban ragadhat — a valóság a `~/.cpanel/logs` naplóban.
- **Új composer-csomag után** a szerveren a régi csomaglista (`bootstrap/cache/packages.php`, nincs a tárolóban)
  maradna → az új csomag nem töltődik be (2026-10-28: „No hint path defined for [curator]”, 500). Ezért a
  `.cpanel.yml` minden telepítéskor `package:discover`-t futtat.
- **Óriásképek:** a 40 MP fölötti kép bélyegképe nem készül el (memória); a behozatali jelentés „Tennivaló”-ként
  név szerint kiírja (2026-os anyagban 1 db: 14765×7384-es logó). Az eredetit nem módosítjuk.

### Feljegyezve a későbbi fázisokra (tulajdonosi rögzítés, 2026-10-13)

- **Export, import MÉG NINCS** *(a helyszín- és a kategória-lap 2026-11-23-án megépült — PROMPT-23, kategóriagazdával végigpróbálva).* A szűkítés modell-szintű, tehát
  ezekre is hatni fog — de amikor elkészülnek, a kategóriagazda fiókjával böngészőből is végig kell
  próbálni őket (a `SorSzintuJogTest` mintájára tesztet is kapnak), és lásd a 4. pont sorba tett
  feladatokra vonatkozó figyelmeztetését.
- **Napi automatikus adatbázis-mentés — ÁPRILISIG KÖTELEZŐ** (`ATALLAS-TERV.md` kockázati pont). **2026-11-23: `scripts/napi-mentes.sh`
  (pipefail + zárósor + gzip -t; `~/mentesek/forgatag2027`, 14 nap) és `scripts/mentes-visszatoltes-proba.sh` (üres próba-adatbázisba,
  táblánkénti összevetés) — helyben bizonyítva; a tárhelyi beállítás: `ATVIZSGALAS.md` 4.** Amint
  valódi beküldések érkeznek, működnie kell (cPanel backup + letöltés a NAS-ra). Még nem sürgős, de
  nem csúszhat a beküldés megnyitása utánra.
  ⚠ A 2026-os NAS-mentés tanulsága: a `pg_dump | gzip` a gzip sikerét jelzi, nem a pg_dumpét —
  az új mentés a zárójelet („dump complete”) is ellenőrizze, különben a félbeszakadt mentés néma.
  🔴 **A mentés TITOK** (2026-11-18): benne vannak a titkosított titkos beállítások (`secret_settings`), amelyek az APP_KEY-jel
  visszafejthetők — a mentés ne kerüljön a `.env` mellé, felhőbe szinkronizált vagy megosztott helyre.

### A 2026-os adatok mentése (2026-10-21) — az ALAPANYAG
**Helye: `E:\Work\mysites\forgatag.ro\MENTES-2026\2026-10-21\`** (a fejlesztőgépen; NEM git-tároló,
személyes adatot tartalmaz). Teljes PostgreSQL-mentés (visszatöltve ellenőrizve), a Directus fájltára
eredeti méretben (1091 fájl, sha256-tal), a téma-JSON külön (`tema/theme-data.json`).
Mi van benne és mi gyanús: **`MENTES-LELTAR.md`**. Importnál innen dolgozz, ne a NAS-ról.

## 9. Nyitott kérdések — ne döntsd el magad

- A 2027-es előkészítő napok pontos száma (most 2 — „kettő biztos”; a Beállításokban átírható).
- A koordinátorok értesítési címei (a Beállításokban üresen állnak — nem találunk ki címet).
- A jóváhagyók személye; a kategóriagazdák névsora.
- Kik kapnak arculat-szerkesztő fiókot.
- ~~Melyik médiatár-megoldás~~ — eldöntve (2/d), megépítve (8. pont, „Médiatár”).
- A szponzorszintek: a 2027-es kezdőlista a 2025-ös 9 szint (román név nélkül), 2026-ban viszont 11 szint volt,
  más nevekkel (pl. „Szervezők”, „Médiapartnerek”, „Társszervezők”). Melyik legyen a 2027-es lista?
- A behozott, semmihez nem kötött képek sorsa: 34 demó-kép (2026-os próbatartalom) és 25 egyéb, „Rendezetlen”-ben.
- A zárt tárba tett 26 beküldött fotó (2026-ban meg nem jelent programoké): megtartsuk-e?
