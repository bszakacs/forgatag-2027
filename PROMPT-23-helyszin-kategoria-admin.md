# Prompt Code-nak — 23. Helyszínek és kategóriák az adminban

> **Használat:** másold be Code-nak.

---

## Miért ez a kör

Az átvizsgálás (`ATVIZSGALAS.md`, 7. nyitott pont) derítette ki: **a helyszíneknek és a
kategóriáknak nincs admin-lapjuk.**

**2026-ban ez ingyen volt** — a Directus minden gyűjteményhez magától csinált szerkesztőfelületet,
ezért senkinek nem tűnt fel. A 2027-es rendszerben csak a tételesen felsorolt gyűjtemények épültek
meg; a helyszínek és a kategóriák a `seed/` fájlokból töltődtek be, és felületet sosem kaptak.

🔴 **A tavaszi beküldés ezen áll:** a programgazdák kategóriákba küldenek be, a helyszínt az űrlapon
választják. Ha új helyszín vagy kategória csak fejlesztővel vehető fel, az minden tavaszi
változásnál elakadás.

## Olvasd el ELŐSZÖR

- `ALLAPOT.md`, `CLAUDE.md`, `ATVIZSGALAS.md` (7. nyitott pont).

---

## 1. Helyszínek

**Hierarchikus** — 2026-ban 32 alhelyszín tartozott a Vár alá. **Ugyanaz a fa-szerkesztés kell, mint
a menünél** — azt már megírtuk magunknak, **van minta, ne építs bővítményre.**

Kétnyelvű (a román helyszínnevek 2026-ban külön munkával készültek — ne vesszenek el).

**A térkép-pozíciót ne itt szerkesszük** — arra ott a térkép-szerkesztő. De **látszódjon**, hogy egy
helyszínnek van-e pozíciója, és legyen róla **átlépés** a térkép-szerkesztőbe.

## 2. Kategóriák

Név (HU/RO), sorrend, és ami a 2026-os modellben hozzá tartozott.

**Két szabály, ami 2026-os döntés, és így is marad:**

- **A kategória törlése NEM törli a benne lévő programokat**, csak árvásítja őket (a program
  kategória nélkül marad).
- **A „védett kategória" korlát megszűnt** — az admin és a koordinátor szabadon kezelheti őket.

⚠️ **Törlés előtt a felület mondja meg, hány program válik kategória nélkülivé.** 2026-ban ez
némán történt.

## 3. Amit szándékosan NEM teszünk az adminba

🔴 **A kategóriánkénti extra űrlapmezők kódban maradnak.** Ha valaki új kategóriát vesz fel, az
**csak az alapmezőket** kapja — ez tudatos hibatűrés, nem hiányosság.

**De a felület mondja ki**, hogy ehhez a kategóriához vannak-e extra mezők, és ha nincsenek, hogy
azok fejlesztői feladatok. Különben a koordinátor azt hiszi, elromlott valami.

*(A `PROMPT-08`-ban épült jelzés arra az esetre, ha a konfiguráció nem létező kategóriára hivatkozik
— ezt ne bontsd el.)*

## 4. A helyszínlista rendbetétele — amit a szervezők kérnek majd

⚠️ **A projektben három eltérő szám van a helyszínekre: 59 / 52 / 46.** Ezt a szervezőknek kell
átnézniük a tavaszi beküldés előtt.

**A felület segítse ezt:** legyen látható, melyik helyszínhez tartozik program, melyikhez nem, és
melyiknek nincs térkép-pozíciója. Így a szervezők végig tudnak menni a listán.

**Te ne dönts arról, melyik helyszín maradjon** — csak tedd átláthatóvá.

## 5. Jogosultság

🔴 **Új felület épül, tehát a 4. adósság szabálya él:** **minden szerepkörrel végig kell próbálni**,
a közvetlen címet is begépelve. A kategóriagazda a kategóriákat **ne szerkeszthesse** — az övé csak
a saját kategóriájának a *programjai*.

## 6. Menü

`CLAUDE.md` 2/b: **ne vegyél fel új főmenüpontot.** A helyszínek és a kategóriák a meglévő
**„Tartalom"** csoportba valók. Ha nem egyértelmű, **kérdezz.**

## 7. Ellenőrzés, mielőtt készre jelented

- **Új helyszín felvehető**, alhelyszínként is, és **megjelenik a beküldő űrlap helyszínválasztójában.**
- **Új kategória felvehető**, és **megjelenik a kategóriaválasztóban** — alapmezőkkel.
- Egy kategória **törlésekor a felület kiírja**, hány program válik kategória nélkülivé, és a
  programok **tényleg megmaradnak.**
- A fa **fogd-és-vidd átrendezése** működik, **375 px-en is** (a menünél a nyíl-gombok voltak a
  biztos út mobilon — ugyanaz kell).
- **Minden szerepkörrel végigpróbálva**, a közvetlen címet is begépelve.
- Élesben is telepítve és megnézve.

---

## Munkamód

- Ne írj döntéskérő dokumentumot. Ahol részletkérdés merül fel, döntsd el a legkonzervatívabb
  irányba, csináld meg, és egy sorban írd le, mit döntöttél.
- **Néma hiba tilos** — különösen a törlésnél.
- **Jelentés: legfeljebb 5 sor** + külön a felhasználónak szóló teendők.
- **A kör végén frissítsd az `ALLAPOT.md`-t**, és zárd le az `ATVIZSGALAS.md` 7. nyitott pontját.
