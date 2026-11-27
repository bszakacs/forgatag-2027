<?php

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Models\ProgramItem;
use App\Models\Scopes\ProgramScope;
use App\Models\User;
use App\Models\Venue;
use App\Support\HelyszinFa;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Url;
use RuntimeException;
use UnitEnum;

/**
 * A helyszínek (/admin/helyszinek, PROMPT-23) — SAJÁT fa-szerkesztő a menü mintájára (App\Filament\Pages\Menuk), bővítmény
 * NÉLKÜL. A fa a hova-tartozást írja (helyszín → terme), két úton, ugyanabba az író-útba (App\Support\HelyszinFa):
 *  · fogd-és-vidd (a Filament beépített Sortable-direktívája, érintőképernyőn is),
 *  · nyíl-gombok: → beljebb (a fölötte álló helyszín terme lesz) / ← kijjebb (önálló lesz) — mobilon ez a biztos út;
 *    plusz a Szerkesztés ablak „Melyik helyszín terme?” mezője, ahol BÁRMELY helyszín választható.
 *
 * A helyszínlista átnézéséhez (PROMPT-23, 4.: a projektben három eltérő szám van — 59/52/46 — a szervezők döntenek):
 * soronként a programszám, a térkép-pozíció és a román név; fent számláló + szűrő (program nélkül / pozíció nélkül /
 * román név nélkül). A felület NEM dönti el, melyik helyszín maradjon — csak átláthatóvá teszi.
 * A térkép-pozíciót itt NEM szerkesztjük (arra a térkép-szerkesztő van) — innen oda átlépés visz.
 */
class Helyszinek extends Page
{
    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Tartalom;

    protected static ?string $navigationLabel = 'Helyszínek';

    protected static ?string $title = 'Helyszínek';

    protected static ?string $slug = 'helyszinek';

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.pages.helyszinek';

    /** Átnéző szűrő: '' | program-nelkul | pozicio-nelkul | roman-nelkul (a címsorban megmarad). */
    #[Url(as: 'szuro')]
    public string $szuro = '';

    #[Url(as: 'q')]
    public string $kereses = '';

    /** Újrarajzolás-számláló (mint a menünél): minden mentés után a fa a valós állapotból rajzolódik. */
    public int $rev = 0;

    public const SZUROK = [
        'program-nelkul' => 'Program nélkül',
        'pozicio-nelkul' => 'Térkép-pozíció nélkül',
        'roman-nelkul' => 'Román név nélkül',
    ];

    public static function canAccess(): bool
    {
        $u = auth('web')->user();

        return $u instanceof User && $u->role->canEditVenues();
    }

    /**
     * Soronkénti adat a nézetnek: programszám (saját + a termeié), térkép-állapot, román név. A sor-szintű szűkítés nélkül
     * számol (a lapot csak szuperadmin/koordinátor éri el, de a szám mindenkié).
     *
     * @return array<int, array{db: int, teszt: int, termekDb: int, terkep: string, terkepSzint: string, roman: bool}>
     */
    public function adatok(): array
    {
        // Nem gyorsítótárazott: egy lépés (mozgatás, törlés) után ugyanabban a kérésben is a friss állapotot adja.
        return (function () {
            $mind = Venue::query()->get()->keyBy('id');
            $db = ProgramItem::withoutGlobalScope(ProgramScope::class)->whereNotNull('venue_id')
                ->selectRaw('venue_id, count(*) as db, sum(case when is_test then 1 else 0 end) as teszt')
                ->groupBy('venue_id')->get()->keyBy('venue_id');
            $ki = [];
            foreach ($mind as $v) {
                $szulo = $v->parent_id ? $mind->get($v->parent_id) : null;
                [$terkep, $szint] = match (true) {
                    $v->vanPozicio() && $v->map_edge => ["a {$v->map_zone->label()} szélén · {$v->map_no}.", 'ok'],
                    $v->vanPozicio() => ["{$v->map_zone->label()} · {$v->map_no}.", 'ok'],
                    $szulo?->vanPozicio() ?? false => ["a szülő jelölője ({$szulo->map_no}.)", 'ok'],
                    default => ['nincs térkép-pozíció', 'hiany'],
                };
                $ki[$v->id] = [
                    'db' => (int) ($db[$v->id]->db ?? 0),
                    'teszt' => (int) ($db[$v->id]->teszt ?? 0),
                    'termekDb' => 0,
                    'terkep' => $terkep,
                    'terkepSzint' => $szint,
                    'roman' => filled($v->name_ro),
                ];
            }
            foreach ($mind as $v) {
                if ($v->parent_id && isset($ki[$v->parent_id])) {
                    $ki[$v->parent_id]['termekDb'] += $ki[$v->id]['db'];
                }
            }

            return $ki;
        })();
    }

    /**
     * @param  array<int, array<string, mixed>>  $a  adatok()
     * @return array{osszes: int, program-nelkul: int, pozicio-nelkul: int, roman-nelkul: int}
     */
    public function szamok(array $a): array
    {
        $a = collect($a);

        return [
            'osszes' => $a->count(),
            'program-nelkul' => $a->filter(fn ($s) => $s['db'] === 0)->count(),
            'pozicio-nelkul' => $a->filter(fn ($s) => $s['terkepSzint'] === 'hiany')->count(),
            'roman-nelkul' => $a->filter(fn ($s) => ! $s['roman'])->count(),
        ];
    }

    public function szurt(): bool
    {
        return $this->szuro !== '' || trim($this->kereses) !== '';
    }

    /** @return Collection<int, Venue> a fa (ábécé), gyerekekkel */
    public function fa(): Collection
    {
        return HelyszinFa::rendez(Venue::query()->with('parent')->get());
    }

    /** @return Collection<int, Venue> szűrt nézet: lapos lista (a fa nem rendezhető szűrve — a mentés a TELJES fát várja) */
    public function talalatok(array $a): Collection
    {
        $q = mb_strtolower(trim($this->kereses));

        return HelyszinFa::rendez(Venue::query()->with('parent')->get())
            ->flatMap(fn (Venue $v) => [$v, ...$v->children])
            ->filter(fn (Venue $v) => match ($this->szuro) {
                'program-nelkul' => $a[$v->id]['db'] === 0,
                'pozicio-nelkul' => $a[$v->id]['terkepSzint'] === 'hiany',
                'roman-nelkul' => ! $a[$v->id]['roman'],
                default => true,
            })
            ->filter(fn (Venue $v) => $q === '' || str_contains(mb_strtolower($v->name . ' ' . $v->name_ro . ' ' . $v->address), $q))
            ->values();
    }

    public function szur(string $szuro): void
    {
        $this->szuro = array_key_exists($szuro, self::SZUROK) && $this->szuro !== $szuro ? $szuro : '';
    }

    /** Fogd-és-vidd után: a böngésző a TELJES fát küldi (id + children). */
    public function mentFa(array $fa): void
    {
        $this->vedett(function () use ($fa) {
            $n = HelyszinFa::save($fa);
            $n > 0
                ? Notification::make()->title($n === 1 ? 'A helyszín új helyre került.' : "{$n} helyszín új helyre került.")->success()->send()
                : Notification::make()->title('Nem változott semmi.')
                    ->body('A helyszínek sorrendje ábécérend (mint a publikus listákon) — húzással csak az változtatható, melyik helyszín melyiknek a terme.')
                    ->info()->send();
        });
    }

    public function mozgat(int $id, string $irany): void
    {
        $this->vedett(function () use ($id, $irany) {
            HelyszinFa::move($id, $irany);
            $v = Venue::with('parent')->findOrFail($id);
            Notification::make()->title($v->parent ? "„{$v->name}” mostantól „{$v->parent->name}” terme." : "„{$v->name}” mostantól önálló helyszín.")->success()->send();
        });
    }

    /** Jog + a hiba emberi nyelven (néma hiba tilos). Hiba után a fa a valós állapotból rajzolódik újra. */
    private function vedett(callable $lepes): void
    {
        abort_unless(static::canAccess(), 403);
        $this->rev++;
        try {
            $lepes();
        } catch (InvalidArgumentException $e) {
            Notification::make()->title('Nem sikerült')->body($e->getMessage())->danger()->persistent()->send();
        }
    }

    /** @return array<int, \Filament\Schemas\Components\Component> */
    private function urlap(?Venue $v = null): array
    {
        $vanTerme = $v !== null && $v->children()->exists();

        return [
            Grid::make(['default' => 1, 'md' => 2])->schema([
                TextInput::make('name')->label('Név (magyar)')->required()->maxLength(255)
                    ->rule(fn () => Rule::unique('venues', 'name')->ignore($v?->id))
                    ->validationMessages(['unique' => 'Ilyen nevű helyszín már van.'])
                    ->helperText('Teremnél a szokás: „Helyszín, terem” (pl. „Vár, Csicsergő”).'),
                TextInput::make('name_ro')->label('Név (román)')->maxLength(255)
                    ->helperText('Kézzel fordítva. Ha üres, a román oldalon a magyar név látszik.'),
                TextInput::make('address')->label('Cím (magyar)')->maxLength(255),
                TextInput::make('address_ro')->label('Cím (román)')->maxLength(255),
            ]),
            Select::make('parent_id')->label('Melyik helyszín terme?')->native(false)->searchable()
                ->placeholder('— Önálló helyszín —')
                ->options(fn () => Venue::query()->whereNull('parent_id')->when($v, fn ($q) => $q->whereKeyNot($v->id))
                    ->orderBy('name')->pluck('name', 'id'))
                ->disabled($vanTerme)
                ->helperText($vanTerme
                    ? 'Ennek a helyszínnek termei vannak, ezért nem lehet más terme (legfeljebb két szint). Előbb a termeit tedd ki.'
                    : 'Üresen önálló helyszín. Terem esetén a helyszínlapon a szülő programjai között is látszik, és a térképen a szülő jelölőjét kapja, ha nincs sajátja.'),
            Text::make($v === null
                ? 'A linkben szereplő cím (slug) a névből készül, és utána nem változik — a régi linkek így nem törnek el.'
                : "Cím a linkben: /helyszin/{$v->slug} — nem írható át (a régi linkek és a térkép-adat erre hivatkoznak)."),
        ];
    }

    private static function ujSlug(string $nev): string
    {
        $alap = Str::slug($nev) ?: 'helyszin';
        $slug = $alap;
        for ($i = 2; Venue::query()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$alap}-{$i}";
        }

        return $slug;
    }

    /** A szülő csak főhelyszín lehet, és termes helyszín nem lehet terem (a szerver is ellenőrzi, nem csak a mező). */
    private static function szuloEllenoriz(?int $szulo, ?Venue $v): ?int
    {
        if ($szulo === null) {
            return null;
        }
        $p = Venue::query()->find($szulo);
        if ($p === null || $p->parent_id !== null || $p->id === $v?->id) {
            throw new InvalidArgumentException('Szülőnek csak önálló helyszín választható (teremnek nem lehet terme).');
        }
        if ($v !== null && $v->children()->exists()) {
            throw new InvalidArgumentException('Ennek a helyszínnek termei vannak, ezért nem lehet más terme.');
        }

        return $p->id;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('uj')->label('Új helyszín')
                ->schema($this->urlap())
                ->modalSubmitActionLabel('Hozzáadás')
                ->action(function (array $data): void {
                    abort_unless(static::canAccess(), 403);
                    try {
                        $v = Venue::create([...$data, 'parent_id' => self::szuloEllenoriz($data['parent_id'] ?? null, null), 'slug' => self::ujSlug($data['name'])]);
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->title('Nem sikerült')->body($e->getMessage())->danger()->persistent()->send();

                        return;
                    }
                    $this->rev++;
                    Notification::make()->title("„{$v->name}” felvéve.")
                        ->body('A beküldő űrlap helyszínválasztójában azonnal megjelenik. Térkép-pozíciót a Térkép-szerkesztőben kaphat.')
                        ->success()->send();
                }),
            Action::make('terkep')->label('Térkép-szerkesztő')->color('gray')
                ->url(fn () => TerkepSzerkeszto::getUrl()),
        ];
    }

    private function sajat(int $id): Venue
    {
        return Venue::query()->findOrFail($id);
    }

    public function szerkesztAction(): Action
    {
        return Action::make('szerkeszt')->label('Szerkesztés')->iconButton()->icon('heroicon-o-pencil-square')
            ->modalHeading(fn (array $arguments) => 'Helyszín: ' . $this->sajat((int) $arguments['id'])->name)
            ->schema(fn (array $arguments) => $this->urlap($this->sajat((int) $arguments['id'])))
            ->modalSubmitActionLabel('Mentés')
            ->fillForm(fn (array $arguments) => $this->sajat((int) $arguments['id'])->only(['name', 'name_ro', 'address', 'address_ro', 'parent_id']))
            ->action(function (array $data, array $arguments): void {
                abort_unless(static::canAccess(), 403);
                $v = $this->sajat((int) $arguments['id']);
                try {
                    $data['parent_id'] = $v->children()->exists() ? null : self::szuloEllenoriz($data['parent_id'] ?? null, $v);
                    $v->update($data);
                } catch (InvalidArgumentException $e) {
                    Notification::make()->title('Nem sikerült')->body($e->getMessage())->danger()->persistent()->send();

                    return;
                }
                $this->rev++;
                Notification::make()->title('Helyszín elmentve.')->success()->send();
            });
    }

    /**
     * Törlés: ha akadálya van (programok, termek), az ablak az OKOT mondja ki, és törlés gomb nincs — telefonon is látszik
     * (egy szürke gomb súgója érintésre nem jelenne meg).
     */
    public function torolAction(): Action
    {
        return Action::make('torol')->label('Törlés')->iconButton()->icon('heroicon-o-trash')->color('danger')
            ->modalHeading(fn (array $arguments) => 'Törlés: ' . $this->sajat((int) $arguments['id'])->name)
            ->modalDescription(fn (array $arguments) => $this->sajat((int) $arguments['id'])->torlesAkadaly()
                ?? 'A helyszínhez nem tartozik program és terem. A törlés nem vonható vissza.')
            ->modalSubmitActionLabel('Törlés')
            ->modalSubmitAction(fn (Action $action, array $arguments) => $this->sajat((int) $arguments['id'])->torlesAkadaly() ? false : $action->color('danger'))
            ->modalCancelActionLabel('Bezárás')
            ->action(function (array $arguments): void {
                abort_unless(static::canAccess(), 403);
                $v = $this->sajat((int) $arguments['id']);
                try {
                    $v->delete();
                } catch (RuntimeException $e) {
                    Notification::make()->title('Nem törölhető')->body($e->getMessage())->danger()->persistent()->send();

                    return;
                }
                $this->rev++;
                Notification::make()->title("„{$v->name}” törölve.")->success()->send();
            });
    }
}
