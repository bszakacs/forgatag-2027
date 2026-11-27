<?php

namespace App\Support;

use App\Models\Venue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * A helyszínek fájának EGYETLEN író-útja (PROMPT-23) — a menüfa (App\Support\MenuTree) mintájára, bővítmény nélkül.
 *
 * Két különbség a menühöz képest, mindkettő tudatos:
 *  · A fa CSAK a hova-tartozást írja (melyik helyszín melyiknek a terme). A testvérek SORRENDJE ábécé — a publikus listák
 *    (helyszínlista, programkereső, beküldő űrlap, térkép-szerkesztő) mind név szerint rendeznek, 2026-ban is. Külön
 *    sorrend-mező holt adat lenne (semmi nem olvasná) — ezért nincs.
 *  · Legfeljebb 2 szint (helyszín → terme): a térkép (Terkep::jeloloje — a terem a szülője jelölőjét kapja) és a helyszínlap
 *    (a helyszín ÉS a termei programjai) is egy szintet tud.
 *
 * Hibás fát NEM ír ki félig — kivétellel áll meg emberi nyelvű okkal, a felület kiírja.
 */
class HelyszinFa
{
    public const MAX_DEPTH = 2;

    /** @return list<array{id: int, children: list<mixed>}> a fa a felület rendjében (ábécé) */
    public static function tree(): array
    {
        return self::epit(Venue::query()->get(['id', 'name', 'parent_id']), fn (Venue $v) => ['id' => $v->id, 'children' => []]);
    }

    /**
     * A helyszínek fává rendezve, ábécé szerint (a nézet ezt rajzolja). A gyerekek a `children` relációba kerülnek.
     *
     * @param  Collection<int, Venue>  $mind
     * @return Collection<int, Venue>
     */
    public static function rendez(Collection $mind): Collection
    {
        // Ugyanaz az ábécé, mint a publikus helyszínlistán (EGY forrás: ProgramKartya::abc, magyar rendezés).
        $abc = fn (Collection $c) => ProgramKartya::abc($c, fn (Venue $v) => $v->name);
        $gyerek = $mind->groupBy(fn (Venue $v) => $v->parent_id ?? 0);
        foreach ($mind as $v) {
            $v->setRelation('children', $abc($gyerek[$v->id] ?? collect()));
        }
        // Árva (a szülője nincs a listán) — gyökérként látszik, ne tűnjön el.
        $idk = $mind->pluck('id')->flip();

        return $abc($mind->filter(fn (Venue $v) => $v->parent_id === null || ! isset($idk[$v->parent_id])));
    }

    /**
     * Kiírja a fát (csak a hova-tartozást).
     *
     * @param  list<array{id: int|string, children?: list<mixed>}>  $fa
     * @return int hány helyszín került máshová
     *
     * @throws InvalidArgumentException emberi nyelvű okkal
     */
    public static function save(array $fa): int
    {
        $szulok = [];
        $bejar = function (array $agak, ?int $szulo, int $melyseg) use (&$bejar, &$szulok): void {
            foreach ($agak as $ag) {
                if (! is_array($ag) || ! isset($ag['id'])) {
                    throw new InvalidArgumentException('Hibás helyszínfa érkezett.');
                }
                $id = (int) $ag['id'];
                if ($melyseg > self::MAX_DEPTH) {
                    throw new InvalidArgumentException('Teremnek nem lehet terme: a helyszínek legfeljebb két szintűek (helyszín → terme). '
                        . 'Ha egy termes helyszínt akarsz valami alá tenni, előbb a termeit tedd ki.');
                }
                if (array_key_exists($id, $szulok)) {
                    throw new InvalidArgumentException('Egy helyszín kétszer szerepelt a fában.');
                }
                $szulok[$id] = $szulo;
                $bejar($ag['children'] ?? [], $id, $melyseg + 1);
            }
        };
        $bejar($fa, null, 1);

        $mostani = Venue::query()->pluck('parent_id', 'id')->all();
        $a = array_keys($mostani);
        $b = array_keys($szulok);
        sort($a);
        sort($b);
        if ($a !== $b) {
            throw new InvalidArgumentException('A helyszínlista közben megváltozott (más is szerkeszti?). Töltsd újra a lapot.');
        }

        $valtozott = array_filter($szulok, fn (?int $p, int $id) => $mostani[$id] !== $p, ARRAY_FILTER_USE_BOTH);
        DB::transaction(function () use ($valtozott): void {
            foreach ($valtozott as $id => $p) {
                Venue::whereKey($id)->update(['parent_id' => $p]);
            }
        });

        return count($valtozott);
    }

    /**
     * Gombbal: „beljebb” = a fölötte álló (ábécében előző) főhelyszín terme lesz; „kijjebb” = önálló helyszín lesz.
     *
     * @throws InvalidArgumentException ha a lépés nem lehetséges
     */
    public static function move(int $id, string $irany): void
    {
        $v = Venue::query()->findOrFail($id);
        $fa = self::tree();

        if ($irany === 'kijjebb') {
            if ($v->parent_id === null) {
                throw new InvalidArgumentException('Ez már önálló helyszín (nem terem).');
            }
            $fa = self::kivesz($fa, $id);
            $fa[] = ['id' => $id, 'children' => []];
        } elseif ($irany === 'beljebb') {
            if ($v->parent_id !== null) {
                throw new InvalidArgumentException('Ez már egy helyszín terme — teremnek nem lehet terme.');
            }
            $i = array_search($id, array_column($fa, 'id'), true);
            if ($i === false || $i === 0) {
                throw new InvalidArgumentException('Fölötte nincs helyszín, aminek a terme lehetne. (A „Szerkesztés” ablakban bármelyik helyszínt választhatod szülőnek.)');
            }
            $elem = $fa[$i];
            array_splice($fa, $i, 1);
            $fa[$i - 1]['children'][] = $elem;
        } else {
            throw new InvalidArgumentException('Ismeretlen irány.');
        }

        self::save($fa);
    }

    /** @param Collection<int, Venue> $mind @return list<array{id: int, children: list<mixed>}> */
    private static function epit(Collection $mind, callable $sor): array
    {
        return self::rendez($mind)->map(fn (Venue $v) => [
            ...$sor($v),
            'children' => $v->children->map(fn (Venue $c) => ['id' => $c->id, 'children' => []])->values()->all(),
        ])->values()->all();
    }

    private static function kivesz(array $fa, int $id): array
    {
        foreach ($fa as $i => $ag) {
            if ($ag['id'] === $id) {
                array_splice($fa, $i, 1);

                return $fa;
            }
            $fa[$i]['children'] = array_values(array_filter($ag['children'], fn ($c) => $c['id'] !== $id));
        }

        return $fa;
    }
}
