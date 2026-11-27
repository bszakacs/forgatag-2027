# Prompt Code-nak — 22. Élesítés előtti átvizsgálás

> **Használat:** másold be Code-nak.
> **Ez NEM az élesítés.** Ez az, ami biztonságossá teszi.

---

## Miért külön kör

A funkciók megvannak, de a biztonsági és üzemeltetési állapotot **egyszer, egyben** át kell nézni.
Ennek a körnek **nincs új funkciója** — a végterméke egy **jelentés** és a benne talált hibák javítása.

---

## 1. Sor-szintű jog — a legfontosabb rész

🔴 **A sor-szintű jogot egyszer mértük meg, 2026 októberében.** Azóta **nyolc új admin-felület épült:**

médiatár · hírek · menü · aloldalak · galéria · támogatók · térkép-szerkesztő · az olimpia és az
önkéntes jelentkezései

**Mindegyik külön szivároghat, és a hibája NÉMA:** nem hibaüzenet jön, hanem valaki lát valamit, amit
nem kellene — és évekig nem derül ki.

**Minden szerepkörrel, minden felületen, böngészőből** (nem csak tesztben) nézd végig:

| Mit | Miért |
|---|---|
| a lista | a nyilvánvaló felület |
| a globális kereső | könnyen kimarad |
| a kapcsolatkezelők | pl. a helyszín lapjáról nyíló programlista |
| az export | ha van |
| az import | a Filament import-művelete alapból soronként NEM ellenőriz |
| **a közvetlen cím** | `/admin/.../123/edit` begépelve, idegen rekord azonosítójával — **ez a leggyakrabban kifelejtett eset** |

**Szerepkörönként:** kategóriagazda · fordító · arculat-szerkesztő · csak-olvasó · programgazda
(beküldői fiók az adminba).

## 2. Személyes adat — célzott ellenőrzés

🔴 **Az önkéntes-jelentkezések kiskorúak adatait tartalmazzák**, szülői hozzájárulás-fájlokkal.

- A feltöltött fájlok **nem érhetők el a webről** — próbáld meg közvetlen címmel, kijelentkezve.
- A beküldött, **még jóvá nem hagyott programfotók** sem.
- **Ki fér hozzá** az önkéntes-jelentkezésekhez? Csak akinek tényleg kell.

## 3. Titkok

- A **titkosított beállítások** (API-kulcs stb.) **nem olvashatók vissza** a felületről.
- A `.env` és a `vendor/` **nem érhető el a webről** — nézd meg újra, mert azóta sok telepítés volt.
- A tárolóban **nincs jelszó, kulcs vagy token.**

## 4. Üzemeltetés — amit még senki nem csinált meg

🔴 **A napi automatikus adatbázis-mentés nincs beállítva.** Ez az `ATALLAS-TERV` kockázati pontja.

**És nem elég beállítani: EGYSZER VISSZA IS KELL TÖLTENI.** A 2026-os NAS-mentés pont azért volt
használhatatlan, mert be volt állítva, de sosem próbáltuk ki — a `pg_dump | gzip` láncban a sikert a
gzip adta vissza, így egy félbeszakadt mentés is késznek látszott.

Írd le a tulajdonosnak, mit állítson be a cPanelben, és **mutasd meg, hogy a visszatöltés működik.**

## 5. Az adósságlista

Menj végig a kilenc tételen az `ALLAPOT.md`-ben. Amit még lehet, **törleszd**; amit nem, annál írd
le, **miért marad** és mikor jön el az ideje.

## 6. Teljesítmény

A programkereső szűrése korábban lassú volt. **Mérd meg újra, élesben**, most hogy a kedvencek és a
dekor is rajta van. **Ez lesz a fesztivál legterheltebb lapja.**

## 7. Amit NE csinálj ebben a körben

- **Ne élesíts.** Az külön, és a legvégén.
- **Ne törölj tesztadatot.** Az az élesítés lépése.
- **Ne építs új funkciót.** Ha hiányt találsz, **írd fel**, ne pótold.

---

## A kör végterméke

Egy **`ATVIZSGALAS.md`** a projektmappába, magyarul:

- mit néztél meg, szerepkörönként és felületenként, **mérhető eredménnyel**,
- **mit találtál** — és ne szépítsd,
- mit javítottál ki menet közben,
- **mi marad nyitva, és mi a kockázata.**

🔴 **„Mindent megnéztem, rendben van" önmagában semmit nem jelent.** A jelentés akkor ér valamit, ha
a tulajdonos látja, pontosan mi lett kipróbálva.

---

## Munkamód

- **Néma hiba tilos** — ez a kör éppen erről szól.
- Ha bármi súlyosat találsz (adatszivárgás, elérhető személyes adat), **azonnal jelezd**, ne a
  jelentés végén.
- **Jelentés: legfeljebb 5 sor** + az `ATVIZSGALAS.md`.
- **A kör végén frissítsd az `ALLAPOT.md`-t.**
