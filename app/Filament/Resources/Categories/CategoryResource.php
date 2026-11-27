<?php

namespace App\Filament\Resources\Categories;

use App\Enums\NavigationGroup;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Resource;
use App\Models\Category;
use App\Support\SubmissionForm;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Kategóriák (Tartalom → Kategóriák, PROMPT-23). 2026-ban a Directus ingyen adott hozzá felületet; 2027-ben eddig csak a
 * seed/ fájlból töltődtek be. Jog: CategoryPolicy (szuperadmin, koordinátor — a kategóriagazda NEM).
 *
 * Három szabály, mind a felületen kimondva (néma hiba tilos):
 *  · TÖRLÉS: a programok megmaradnak, kategória nélkül (FK nullOnDelete, 2026-os döntés) — a megerősítő ablak ELŐTTE kiírja,
 *    hány programot érint (Category::torlesSzoveg), utána az értesítés is.
 *  · EXTRA ŰRLAPMEZŐK: kódban maradnak (SubmissionForm::extraFieldsBySlug) — új kategória csak az alapmezőket kapja. A lap
 *    kiírja, van-e extra mező, és ha nincs, hogy az fejlesztői feladat (különben a koordinátor hibának hinné).
 *  · A SLUG az extra mezők és a linkek kulcsa → létrehozás után NEM írható át (különben az extra mezők némán leválnának).
 */
class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Tartalom;

    protected static ?string $navigationLabel = 'Kategóriák';

    protected static ?string $modelLabel = 'kategória';

    protected static ?string $pluralModelLabel = 'kategóriák';

    protected static ?string $slug = 'kategoriak';

    protected static ?int $navigationSort = 9;

    protected static ?string $recordTitleAttribute = 'name_hu';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('name_hu')->label('Név (magyar)')->required()->maxLength(255)
                    ->unique(ignoreRecord: true)->validationMessages(['unique' => 'Ilyen nevű kategória már van.']),
                TextInput::make('name_ro')->label('Név (román)')->maxLength(255)
                    ->helperText('Kézzel fordítva. Ha üres, a román oldalon a magyar név látszik.'),
                Text::make(fn (?Category $record) => $record === null
                    ? 'A linkben szereplő cím (slug) a névből készül, és utána nem változik.'
                    : "Cím a linkben: /kategoria/{$record->slug} — nem írható át (a beküldő űrlap extra mezői és a régi linkek erre hivatkoznak).")
                    ->columnSpanFull(),
            ]),
            Section::make('A beküldő űrlap mezői')->columnSpanFull()->schema([
                Text::make(fn (?Category $record) => self::extraLeiras($record)),
                Text::make('A beküldő űrlapon egy programgazda akkor látja ezt a kategóriát, ha a Felhasználók → Programgazdák lapján hozzá van rendelve.'),
            ]),
        ]);
    }

    /** Ki kell mondani, van-e extra mező — ha nincs, az NEM hiba, hanem fejlesztői feladat (PROMPT-23, 3.). */
    public static function extraLeiras(?Category $record): string
    {
        // Emberi nyelven a SubmissionForm::BASE_FIELDS (title, időpontok, venue, description, entry_type, ticket_info, photo).
        $alap = 'Az alapmezők (minden kategóriában): cím, időpont(ok) és napok, helyszín, leírás, belépés módja, jegyinfó, fotó.';
        $extra = $record?->extraFields() ?? [];
        if ($extra === []) {
            return ($record === null ? 'Egy új kategória CSAK az alapmezőket kapja. ' : 'Ennél a kategóriánál CSAK az alapmezők vannak. ')
                . 'Ez nem hiba: a kategóriánkénti extra mezők (pl. fellépő neve, korhatár, jegyár) a programkódban vannak leírva, '
                . 'és egy kategóriához csak fejlesztő veheti fel őket — ha kell, szólj a fejlesztőnek. ' . $alap;
        }
        $mezok = collect($extra)->map(fn (array $m) => $m['label'] . (($m['required'] ?? false) ? ' (kötelező)' : ''))->implode(', ');

        return 'Ennél a kategóriánál a beküldő űrlap ' . count($extra) . ' extra mezőt is kér: ' . $mezok . '. '
            . 'Ezek a programkódban vannak leírva; módosításuk fejlesztői feladat. ' . $alap;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->description('A sorrend a programkereső kategória-szűrőjében és a beküldő űrlap kategóriaválasztójában érvényes (átrendezés: a lista fölötti gombbal). A publikus kategórialista ábécérendben van, mint 2026-ban.')
            ->columns([
                TextColumn::make('name_hu')->label('Név')->searchable()
                    ->description(fn (Category $r) => filled($r->name_ro) ? $r->name_ro : 'nincs román név'),
                TextColumn::make('program_items_count')->label('Program')->counts('programItems')
                    ->tooltip('Hány programnak ez az elsődleges kategóriája (vázlat és teszt is).'),
                TextColumn::make('extra')->label('Beküldő űrlap')
                    ->state(fn (Category $r) => ($n = count($r->extraFields())) > 0 ? "{$n} extra mező" : 'csak alapmezők')
                    ->badge()->color(fn (Category $r) => $r->extraFields() !== [] ? 'info' : 'gray')->visibleFrom('md'),
                TextColumn::make('program_managers_count')->label('Programgazda')->counts('programManagers')->visibleFrom('md'),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                self::torles(DeleteAction::make())->iconButton(),
            ]);
    }

    /** A törlés EGY helyen (lista és szerkesztőlap): előtte kimondja, hány programot érint, utána is. */
    public static function torles(DeleteAction $a): DeleteAction
    {
        $hatas = null;

        return $a
            ->modalHeading(fn (Category $record) => "Törlés: {$record->name_hu}")
            ->modalDescription(fn (Category $record) => $record->torlesSzoveg())
            ->modalSubmitActionLabel('Törlés — a programok megmaradnak')
            ->before(function (Category $record) use (&$hatas): void {
                // A törlés UTÁN a rekord már nem érhető el az értesítésnek — ezért itt, előtte.
                $hatas = [...$record->torlesHatasa(), 'nev' => $record->name_hu];
            })
            ->successNotification(function () use (&$hatas) {
                $n = $hatas['programok'] ?? 0;
                $nev = $hatas['nev'] ?? 'A kategória';

                return $n > 0
                    ? Notification::make()->warning()->persistent()->title("„{$nev}” törölve.")
                        ->body("{$n} program kategória nélkül maradt. Megtalálod őket: Programok → Szűrők → „Kategória nélkül” — adj nekik új kategóriát.")
                    : Notification::make()->success()->title("„{$nev}” törölve.");
            });
    }

    public static function ujSlug(string $nev): string
    {
        $alap = Str::slug($nev) ?: 'kategoria';
        $slug = $alap;
        for ($i = 2; Category::query()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$alap}-{$i}";
        }

        return $slug;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }
}
