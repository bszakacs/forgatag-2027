<x-filament-panels::page>
    {{-- A helyszínek (App\Filament\Pages\Helyszinek, PROMPT-23). A menü-szerkesztő mintája: saját fa, a fogd-és-vidd a Filament
         beépített Sortable-direktívája (x-sortable, közös csoport → szintek között is húzható); a húzás végén a böngésző a
         TELJES fát küldi (mentFa). Mobilon / billentyűzettel a nyíl-gombok érik el ugyanezt. Az alapstílus a menüé
         (menu-szerkeszto.css, fgm-), a helyszín-specifikus kiegészítés külön (helyszin-szerkeszto.css, fgh-). --}}
    <link rel="stylesheet" href="@eszkoz('css/menu-szerkeszto.css')">
    <link rel="stylesheet" href="@eszkoz('css/helyszin-szerkeszto.css')">

    @php($adatok = $this->adatok())
    @php($szamok = $this->szamok($adatok))

    {{-- Átnézés (PROMPT-23, 4.): a szervezők ezzel mennek végig a listán. Döntést a felület nem hoz. --}}
    <div class="fgh-attekintes">
        <p class="fgh-osszes"><b>{{ $szamok['osszes'] }}</b> helyszín a rendszerben.</p>
        <div class="fgh-szurok" role="group" aria-label="Átnézés">
            @foreach (\App\Filament\Pages\Helyszinek::SZUROK as $kulcs => $felirat)
                <button type="button" wire:click="szur('{{ $kulcs }}')"
                    @class(['fgh-szuro', 'fgh-szuro-akt' => $szuro === $kulcs, 'fgh-szuro-nulla' => $szamok[$kulcs] === 0])
                    aria-pressed="{{ $szuro === $kulcs ? 'true' : 'false' }}">{{ $felirat }}: <b>{{ $szamok[$kulcs] }}</b></button>
            @endforeach
            <input type="search" class="fgh-kereso" wire:model.live.debounce.300ms="kereses" placeholder="Keresés névre, címre…" aria-label="Keresés a helyszínek között">
        </div>
        <p class="fgm-sugo">A programszám MINDEN program (vázlat, beküldött, közzétett, teszt) — ami ehhez a helyszínhez van rendelve.
            A helyszínlistát a szervezők nézik át a tavaszi beküldés előtt; a felület csak mutat, nem dönt.</p>
    </div>

    @if ($this->szurt())
        @php($lista = $this->talalatok($adatok))
        <p class="fgm-sugo"><b>Szűrt nézet</b> ({{ $lista->count() }} helyszín) — itt nem lehet áthúzni; a fához kapcsold ki a szűrőt
            @if ($szuro !== '')<button type="button" class="fgh-link" wire:click="szur('')">(szűrő ki)</button>@endif.</p>
        <ul class="fgm-lista" wire:key="szurt-{{ $rev }}">
            @forelse ($lista as $v)
                @include('filament.pages.helyszinek-sor', ['v' => $v, 'adat' => $adatok[$v->id], 'melyseg' => $v->parent_id ? 2 : 1, 'elso' => true, 'szurt' => true, 'csoport' => 'fgh'])
            @empty
                <li class="fgm-ures">Nincs a szűrésnek megfelelő helyszín.</li>
            @endforelse
        </ul>
    @else
        <p class="fgm-sugo">Húzd a <span aria-hidden="true">⠿</span> fogónál fogva egy másik helyszín alá (terme lesz) vagy a fő szintre (önálló lesz),
            vagy használd a nyilakat: <b>→</b> a fölötte álló helyszín terme lesz, <b>←</b> önálló helyszín lesz. Bármely szülő a <b>Szerkesztés</b>
            ablakban is választható. A sorrend <b>ábécérend</b> (mint a publikus listákon) — ezt húzással nem lehet megváltoztatni.
            Legfeljebb {{ \App\Support\HelyszinFa::MAX_DEPTH }} szint (helyszín → terme).</p>

        @php($fa = $this->fa())
        <div wire:key="fa-{{ $rev }}"
             x-data="{
                fa(ul) {
                    if (! ul) return []
                    return [...ul.children].filter((li) => li.hasAttribute('x-sortable-item')).map((li) => ({
                        id: Number(li.getAttribute('x-sortable-item')),
                        children: this.fa(li.querySelector(':scope > .fgm-kids')),
                    }))
                },
                kezdo: null,
                init() { this.kezdo = JSON.stringify(this.fa(this.$refs.gyoker)) },
                vege() {
                    const most = this.fa(this.$refs.gyoker)
                    if (JSON.stringify(most) !== this.kezdo) $wire.mentFa(most)
                },
             }"
             x-on:end.stop="vege()">
            @if ($fa->isEmpty())
                <p class="fgm-ures">Még nincs helyszín. Az „Új helyszín” gombbal adhatsz hozzá.</p>
            @endif
            <ul class="fgm-lista" x-ref="gyoker" x-sortable x-sortable-group="fgh" data-sortable-animation-duration="150">
                @foreach ($fa as $i => $v)
                    @include('filament.pages.helyszinek-sor', ['v' => $v, 'adat' => $adatok[$v->id], 'melyseg' => 1, 'elso' => $i === 0, 'szurt' => false, 'csoport' => 'fgh'])
                @endforeach
            </ul>
        </div>
    @endif
</x-filament-panels::page>
