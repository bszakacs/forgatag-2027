<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Pages\Helyszinek;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Widgets\Figyelmeztetesek;
use App\Models\Category;
use App\Models\ProgramItem;
use App\Models\ProgramManager;
use App\Models\User;
use App\Models\Venue;
use App\Support\HelyszinFa;
use App\Support\HelyszinTerkepImport;
use App\Support\Settings;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * Helyszínek és kategóriák az adminban (PROMPT-23): a helyszínfa (húzás + nyilak, 2 szint), a helyszínlista átnézése
 * (programszám, térkép, román név), a kategória törlése (árvásít, de ELŐTTE kimondja), az extra mezők jelzése, az új helyszín
 * és kategória megjelenése a beküldő űrlapon, és a jog MINDEN szerepkörrel, a közvetlen címet is begépelve.
 */
class HelyszinKategoriaAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
        $seed = json_decode((string) file_get_contents(base_path('seed/settings.json')), true);
        Settings::save([
            'festival' => $seed['festival'],
            'submission' => ['open' => true, 'closed_message' => 'zárva', 'deadline' => null],
            'public' => $seed['public'], 'olympics' => $seed['olympics'], 'volunteer' => $seed['volunteer'],
            'notifications' => $seed['notifications'],
        ]);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@forgatag.test', 'password' => 'hosszu-jelszo-12', 'role' => UserRole::SuperAdmin]);
    }

    private function program(string $cim, ?Venue $v, ?Category $k, array $tobb = []): ProgramItem
    {
        $p = ProgramItem::create(['title' => $cim, 'description' => 'Leírás.', 'status' => 'published', 'category_id' => $k?->id, 'venue_id' => $v?->id]);
        $p->forceFill($tobb)->save(); // az is_test nem tömegesen írható

        return $p;
    }

    // ---- Jog: minden szerepkör, a közvetlen címmel (4. adósság) ----

    public static function szerepkorok(): array
    {
        return collect(UserRole::cases())->mapWithKeys(fn (UserRole $r) => [$r->value => [$r]])->all();
    }

    #[DataProvider('szerepkorok')]
    public function test_jog_minden_szerepkorrel_kozvetlen_cimmel(UserRole $szerep): void
    {
        $k = Category::create(['slug' => 'borkert', 'name_hu' => 'Borkert']);
        $u = User::create(['name' => 'X', 'email' => "{$szerep->value}@forgatag.test", 'password' => 'hosszu-jelszo-12', 'role' => $szerep]);
        if ($szerep === UserRole::CategoryOwner) {
            $u->categories()->attach($k);
        }
        $this->actingAs($u);
        $szabad = in_array($szerep, [UserRole::SuperAdmin, UserRole::Coordinator], true);

        foreach (['/admin/helyszinek', '/admin/helyszinek?szuro=program-nelkul', '/admin/kategoriak', '/admin/kategoriak/create', "/admin/kategoriak/{$k->id}/edit"] as $cim) {
            $v = $this->get($cim);
            $szabad ? $v->assertOk() : $v->assertForbidden();
        }
        // A menüben sem látszik, akinek nem szabad.
        $this->assertSame($szabad, Helyszinek::canAccess());
        $this->assertSame($szabad, CategoryResource::canViewAny());
    }

    public function test_kategoriagazda_livewire_hivassal_sem_ir(): void
    {
        $k = Category::create(['slug' => 'borkert', 'name_hu' => 'Borkert']);
        $kg = User::create(['name' => 'KG', 'email' => 'kg@forgatag.test', 'password' => 'hosszu-jelszo-12', 'role' => UserRole::CategoryOwner]);
        $kg->categories()->attach($k);
        $this->actingAs($kg);
        $this->assertFalse($kg->can('update', $k));
        $this->assertFalse($kg->can('delete', $k));
        $this->assertFalse($kg->can('create', Category::class));
        $this->assertFalse($kg->can('update', Venue::create(['slug' => 'var', 'name' => 'Vár'])));
        Livewire::test(Helyszinek::class)->assertForbidden();
    }

    // ---- Helyszínfa ----

    public function test_helyszinfa_hova_tartozas_abc_sorrend_es_ket_szint(): void
    {
        $var = Venue::create(['slug' => 'var', 'name' => 'Vár']);
        $terem = Venue::create(['slug' => 'var-terem', 'name' => 'Vár, Terem', 'parent_id' => $var->id]);
        $bernady = Venue::create(['slug' => 'bernady', 'name' => 'Bernády Ház']);
        $uj = Venue::create(['slug' => 'var-uj', 'name' => 'Vár, Új terem']);

        // A fa ábécében: Bernády, Vár (→ Terem), Vár, Új terem.
        $this->assertSame([$bernady->id, $var->id, $uj->id], array_column(HelyszinFa::tree(), 'id'));

        // Húzás: az új terem a Vár alá; a testvérek sorrendje nem számít (ábécé marad).
        $n = HelyszinFa::save([['id' => $uj->id, 'children' => []], ['id' => $var->id, 'children' => [['id' => $terem->id, 'children' => []]]], ['id' => $bernady->id, 'children' => []]]);
        $this->assertSame(0, $n, 'csak sorrend változott → nem írt semmit');
        HelyszinFa::save([['id' => $bernady->id, 'children' => []], ['id' => $var->id, 'children' => [['id' => $terem->id, 'children' => []], ['id' => $uj->id, 'children' => []]]]]);
        $this->assertSame($var->id, $uj->fresh()->parent_id);

        // Harmadik szint: elutasítva, semmi nem íródik ki félig.
        try {
            HelyszinFa::save([['id' => $bernady->id, 'children' => [['id' => $var->id, 'children' => [['id' => $terem->id, 'children' => []], ['id' => $uj->id, 'children' => []]]]]]]);
            $this->fail('A 3. szintet el kellett volna utasítani.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('két szintűek', $e->getMessage());
        }
        $this->assertNull($var->fresh()->parent_id);

        // Hiányos fa (közben valaki felvett egy helyszínt): elutasítva.
        $this->expectException(InvalidArgumentException::class);
        HelyszinFa::save([['id' => $var->id, 'children' => []]]);
    }

    public function test_nyil_gombok_beljebb_kijjebb(): void
    {
        $var = Venue::create(['slug' => 'var', 'name' => 'Vár']);
        $uj = Venue::create(['slug' => 'var-uj', 'name' => 'Vár, Új terem']);
        $this->actingAs($this->admin);

        Livewire::test(Helyszinek::class)->call('mozgat', $uj->id, 'beljebb')->assertNotified("„Vár, Új terem” mostantól „Vár” terme.");
        $this->assertSame($var->id, $uj->fresh()->parent_id);
        // A termes Vár nem mehet beljebb; a terem tovább nem.
        Livewire::test(Helyszinek::class)->call('mozgat', $uj->id, 'beljebb')->assertNotified('Nem sikerült');
        Livewire::test(Helyszinek::class)->call('mozgat', $uj->id, 'kijjebb');
        $this->assertNull($uj->fresh()->parent_id);
        // A legelső helyszín fölött nincs semmi.
        Livewire::test(Helyszinek::class)->call('mozgat', $var->id, 'beljebb')->assertNotified('Nem sikerült');
    }

    public function test_uj_helyszin_alhelyszinkent_es_megjelenik_a_bekuldo_urlapon(): void
    {
        $var = Venue::create(['slug' => 'var', 'name' => 'Vár']);
        $k = Category::create(['slug' => 'borkert', 'name_hu' => 'Borkert']);
        $this->actingAs($this->admin);

        Livewire::test(Helyszinek::class)
            ->callAction('uj', ['name' => 'Vár, Kisterem', 'name_ro' => 'Cetate, Sala mică', 'parent_id' => $var->id])
            ->assertHasNoActionErrors();
        $uj = Venue::where('name', 'Vár, Kisterem')->firstOrFail();
        $this->assertSame('var-kisterem', $uj->slug);
        $this->assertSame($var->id, $uj->parent_id);

        // Ugyanaz a név még egyszer: emberi hiba, nem jön létre.
        Livewire::test(Helyszinek::class)->callAction('uj', ['name' => 'Vár, Kisterem'])->assertHasActionErrors(['name' => 'unique']);

        $pm = ProgramManager::create(['name' => 'PG', 'email' => 'pg@example.test', 'password' => 'titok-jelszo', 'active' => true]);
        $pm->categories()->attach($k);
        $this->actingAs($pm, 'bekuldo')->get('/bekuldes/borkert')->assertOk()->assertSee('Vár → Vár, Kisterem');
    }

    public function test_attekintes_programszam_terkep_es_roman_nev(): void
    {
        $var = Venue::create(['slug' => 'var', 'name' => 'Vár', 'name_ro' => 'Cetate', 'map_zone' => 'castle', 'map_x' => 10, 'map_y' => 20, 'map_no' => 3]);
        $terem = Venue::create(['slug' => 'var-terem', 'name' => 'Vár, Terem', 'parent_id' => $var->id]);
        $ures = Venue::create(['slug' => 'ures', 'name' => 'Üres hely', 'name_ro' => 'Loc gol']);
        $this->program('A', $terem, null);
        $this->program('B', $terem, null, ['is_test' => true]);
        $this->actingAs($this->admin);

        $lap = Livewire::test(Helyszinek::class);
        $a = $lap->instance()->adatok();
        $this->assertSame(['db' => 2, 'teszt' => 1], array_intersect_key($a[$terem->id], ['db' => 0, 'teszt' => 0]));
        $this->assertSame(2, $a[$var->id]['termekDb']);
        $this->assertSame('ok', $a[$terem->id]['terkepSzint'], 'a terem a szülő jelölőjét kapja');
        $this->assertSame('hiany', $a[$ures->id]['terkepSzint']);
        $this->assertSame(['osszes' => 3, 'program-nelkul' => 2, 'pozicio-nelkul' => 1, 'roman-nelkul' => 1], $lap->instance()->szamok($a));

        $lap->assertSee('2 program (ebből 1 teszt)')->assertSee('nincs térkép-pozíció')->assertSee('nincs román név')
            ->assertSee('helyszin=' . $var->id, false);
        $lap->call('szur', 'pozicio-nelkul')->assertSee('Üres hely')->assertDontSee('Vár, Terem');
    }

    public function test_helyszin_torles_programmal_vagy_teremmel_nem_megy(): void
    {
        $var = Venue::create(['slug' => 'var', 'name' => 'Vár']);
        $terem = Venue::create(['slug' => 'var-terem', 'name' => 'Vár, Terem', 'parent_id' => $var->id]);
        $p = $this->program('A', $terem, null, ['is_test' => true]);
        $this->actingAs($this->admin);

        $this->assertStringContainsString('1 program tartozik hozzá (ebből 1 tesztprogram', $terem->torlesAkadaly());
        $this->assertStringContainsString('terme', $var->torlesAkadaly());
        $this->assertFalse($this->admin->can('delete', $terem));
        try {
            $terem->delete();
            $this->fail('A modell-őrnek meg kellett volna állítania.');
        } catch (RuntimeException) {
        }
        $this->assertTrue($p->fresh()->venue_id === $terem->id);

        $p->delete();
        Livewire::test(Helyszinek::class)->callAction('torol', arguments: ['id' => $terem->id]);
        $this->assertNull(Venue::find($terem->id));
    }

    public function test_torolt_potlando_helyszint_a_telepites_nem_hozza_vissza(): void
    {
        Venue::create(['slug' => 'var', 'name' => 'Vár']);
        (new HelyszinTerkepImport)->run(fn () => null);
        $this->assertTrue(Venue::where('slug', 'bernady-haz')->exists());

        Venue::where('slug', 'bernady-haz')->firstOrFail()->delete();
        Venue::where('slug', 'var')->update(['name_ro' => null]);
        $naplo = [];
        (new HelyszinTerkepImport)->run(function ($s) use (&$naplo) { $naplo[] = $s; });
        $this->assertFalse(Venue::where('slug', 'bernady-haz')->exists(), 'a törölt helyszín nem jött vissza');
        $this->assertNull(Venue::where('slug', 'var')->value('name_ro'), 'a kiürített román nevet nem töltötte újra');
        $this->assertStringContainsString('az admin kezeli', implode(' ', $naplo));
    }

    // ---- Kategóriák ----

    public function test_uj_kategoria_alapmezokkel_es_megjelenik_a_valasztoban(): void
    {
        Category::create(['slug' => 'borkert', 'name_hu' => 'Borkert', 'sort' => 1]);
        $this->actingAs($this->admin);

        Livewire::test(CreateCategory::class)
            ->assertSee('Egy új kategória CSAK az alapmezőket kapja')
            ->fillForm(['name_hu' => 'Új Kategória Ő', 'name_ro' => 'Categorie nouă'])->call('create')->assertHasNoFormErrors();
        $k = Category::where('name_hu', 'Új Kategória Ő')->firstOrFail();
        $this->assertSame('uj-kategoria-o', $k->slug);
        $this->assertSame(2, (int) $k->sort);
        $this->assertSame([], $k->extraFields());

        Livewire::test(EditCategory::class, ['record' => $k->getRouteKey()])->assertSee('CSAK az alapmezők vannak')
            ->assertSee('csak fejlesztő veheti fel');

        $pm = ProgramManager::create(['name' => 'PG', 'email' => 'pg@example.test', 'password' => 'titok-jelszo', 'active' => true]);
        $pm->categories()->attach(Category::pluck('id'));
        $this->actingAs($pm, 'bekuldo')->get('/bekuldes')->assertOk()->assertSee('Új Kategória Ő');
        $this->actingAs($pm, 'bekuldo')->get('/bekuldes/uj-kategoria-o')->assertOk();
    }

    public function test_extra_mezok_jelzese(): void
    {
        $koncert = Category::create(['slug' => 'koncertforgatag', 'name_hu' => 'Koncertforgatag']);
        $this->actingAs($this->admin);
        Livewire::test(EditCategory::class, ['record' => $koncert->getRouteKey()])
            ->assertSee('1 extra mezőt is kér')->assertSee('Fellépő / zenekar neve (kötelező)');
        Livewire::test(ListCategories::class)->assertSee('1 extra mező');
    }

    public function test_kategoria_torles_elotte_kiirja_utana_a_programok_megmaradnak(): void
    {
        $k = Category::create(['slug' => 'borkert', 'name_hu' => 'Borkert']);
        $masik = Category::create(['slug' => 'film', 'name_hu' => 'Film']);
        $v = Venue::create(['slug' => 'var', 'name' => 'Vár']);
        $a = $this->program('A', $v, $k);
        $b = $this->program('B', $v, $k, ['status' => 'draft']);
        $c = $this->program('C', $v, $masik);
        $c->extraCategories()->attach($k);
        $this->actingAs($this->admin);

        $this->assertStringContainsString('2 program válik KATEGÓRIA NÉLKÜLIVÉ (ebből 1 közzétett)', $k->torlesSzoveg());
        $this->assertStringContainsString('1 programról lekerül ez mint további kategória', $k->torlesSzoveg());

        Livewire::test(EditCategory::class, ['record' => $k->getRouteKey()])
            ->mountAction(DeleteAction::class)
            ->callMountedAction()->assertNotified('„Borkert” törölve.');

        $this->assertNull(Category::find($k->id));
        $this->assertSame(3, ProgramItem::count(), 'a programok megmaradtak');
        $this->assertNull($a->fresh()->category_id);
        $this->assertNull($b->fresh()->category_id);
        $this->assertSame($masik->id, $c->fresh()->category_id);

        // Utána sem néma: a nyitólap mondja, és a Programok listán szűrhető.
        $this->assertContains('2 program kategória nélkül van', array_column(Figyelmeztetesek::uzenetek(), 'cim'));
    }

    public function test_kategoria_sorrend_atrendezheto_es_a_slug_nem_irhato_at(): void
    {
        $a = Category::create(['slug' => 'a', 'name_hu' => 'A', 'sort' => 1]);
        $b = Category::create(['slug' => 'b', 'name_hu' => 'B', 'sort' => 2]);
        $this->actingAs($this->admin);

        Livewire::test(ListCategories::class)->call('reorderTable', [(string) $b->id, (string) $a->id]);
        $this->assertSame(['b', 'a'], Category::orderBy('sort')->pluck('slug')->all());

        Livewire::test(EditCategory::class, ['record' => $a->getRouteKey()])
            ->fillForm(['name_hu' => 'A átnevezve', 'slug' => 'mas'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('a', $a->fresh()->slug, 'a slug az extra mezők kulcsa — nem írható át');
        $this->assertSame('A átnevezve', $a->fresh()->name_hu);
    }
}
