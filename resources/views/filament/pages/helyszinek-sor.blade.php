{{-- Egy helyszín a fában (helyszinek.blade.php). $melyseg: 1 = helyszín, 2 = terme. $szurt: lapos, nem rendezhető nézet. --}}
<li class="fgm-elem" @unless ($szurt) x-sortable-item="{{ $v->id }}" @endunless wire:key="fgh-{{ $v->id }}">
    <div class="fgm-sor">
        @unless ($szurt)<span class="fgm-fogo" x-sortable-handle title="Húzd a helyére" aria-hidden="true">⠿</span>@endunless
        <div class="fgm-szoveg">
            <span class="fgm-cim">{{ $v->name }}</span>
            @if ($szurt && $v->parent)<span class="fgm-cel">terme: {{ $v->parent->name }}</span>@endif
            @if ($adat['roman'])
                <span class="fgm-ro">{{ $v->name_ro }}</span>
            @else
                <span class="fgh-jel fgh-jel-hiany">nincs román név</span>
            @endif
            <span class="fgh-jelek">
                @if ($adat['db'] === 0)
                    <span class="fgh-jel fgh-jel-hiany">0 program</span>
                @else
                    <span class="fgh-jel">{{ $adat['db'] }} program{{ $adat['teszt'] ? " (ebből {$adat['teszt']} teszt)" : '' }}</span>
                @endif
                @if ($adat['termekDb'] > 0)<span class="fgh-jel">+{{ $adat['termekDb'] }} a termeiben</span>@endif
                <span @class(['fgh-jel', 'fgh-jel-hiany' => $adat['terkepSzint'] === 'hiany'])>{{ $adat['terkep'] }}</span>
                <a class="fgh-link" href="{{ \App\Filament\Pages\TerkepSzerkeszto::getUrl(['helyszin' => $v->id]) }}">térkép ↗</a>
                <a class="fgh-link" href="{{ route('hu.helyszin', $v->slug) }}" target="_blank" rel="noopener">lap ↗</a>
            </span>
        </div>
        <div class="fgm-gombok">
            @unless ($szurt)
                <span class="fgm-nyilak">
                    <button type="button" class="fgm-nyil" wire:click="mozgat({{ $v->id }}, 'beljebb')" @disabled($elso || $melyseg >= \App\Support\HelyszinFa::MAX_DEPTH || $v->children->isNotEmpty())
                        title="Beljebb: a fölötte álló helyszín terme lesz" aria-label="Beljebb (a fölötte álló helyszín terme lesz)">→</button>
                    <button type="button" class="fgm-nyil" wire:click="mozgat({{ $v->id }}, 'kijjebb')" @disabled($melyseg === 1)
                        title="Kijjebb: önálló helyszín lesz" aria-label="Kijjebb (önálló helyszín lesz)">←</button>
                </span>
            @endunless
            {{ ($this->szerkesztAction)(['id' => $v->id]) }}
            {{ ($this->torolAction)(['id' => $v->id]) }}
        </div>
    </div>
    @if (! $szurt && $melyseg < \App\Support\HelyszinFa::MAX_DEPTH)
        <ul class="fgm-kids fgm-lista" x-sortable x-sortable-group="{{ $csoport }}" data-sortable-animation-duration="150">
            @foreach ($v->children as $gyerek)
                @include('filament.pages.helyszinek-sor', ['v' => $gyerek, 'adat' => $adatok[$gyerek->id], 'melyseg' => $melyseg + 1, 'elso' => true, 'szurt' => false, 'csoport' => $csoport])
            @endforeach
        </ul>
    @endif
</li>
