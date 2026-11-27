<?php

namespace App\Models;

use App\Enums\ProgramStatus;
use App\Models\Scopes\ProgramScope;
use App\Support\SubmissionForm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['slug', 'name_hu', 'name_ro', 'sort'];

    /** Programok, amelyeknek ez az ELSŐDLEGES kategóriája. */
    public function programItems(): HasMany
    {
        return $this->hasMany(ProgramItem::class);
    }

    /** Programok, amelyekhez a koordinátor további kategóriaként rendelte. */
    public function extraProgramItems(): BelongsToMany
    {
        return $this->belongsToMany(ProgramItem::class);
    }

    public function programManagers(): BelongsToMany
    {
        return $this->belongsToMany(ProgramManager::class);
    }

    /** A kategóriagazdák (admin-felhasználók), akik ezt a kategóriát kezelik. */
    public function owners(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /** A beküldő űrlap kódban leírt extra mezői ehhez a kategóriához (üres = csak az alapmezők). @return list<array<string, mixed>> */
    public function extraFields(): array
    {
        return SubmissionForm::extraFieldsFor($this->slug);
    }

    /**
     * Mi történik, ha törlik (PROMPT-23: a törlés NEM törli a programokat, csak árvásítja — de nem némán).
     * A sor-szintű szűkítés nélkül számol: a törlés mindenkit érint, nem csak azt, amit a törlő lát.
     *
     * @return array{programok: int, kozzeteve: int, teszt: int, tovabbi: int, programgazdak: int, gazdak: int}
     */
    public function torlesHatasa(): array
    {
        $elsodleges = ProgramItem::withoutGlobalScope(ProgramScope::class)->where('category_id', $this->id);

        return [
            'programok' => (clone $elsodleges)->count(),
            'kozzeteve' => (clone $elsodleges)->where('status', ProgramStatus::Published->value)->count(),
            'teszt' => (clone $elsodleges)->where('is_test', true)->count(),
            'tovabbi' => $this->extraProgramItems()->withoutGlobalScope(ProgramScope::class)->count(),
            'programgazdak' => $this->programManagers()->count(),
            'gazdak' => $this->owners()->count(),
        ];
    }

    /** A törlés előtti figyelmeztetés emberi nyelven (a megerősítő ablak szövege). */
    public function torlesSzoveg(): string
    {
        $h = $this->torlesHatasa();
        $sorok = [];
        if ($h['programok'] === 0) {
            $sorok[] = 'Egyetlen programnak sem ez az elsődleges kategóriája — program nem válik kategória nélkülivé.';
        } else {
            $reszlet = array_filter([
                $h['kozzeteve'] ? "{$h['kozzeteve']} közzétett" : null,
                $h['teszt'] ? "{$h['teszt']} tesztprogram" : null,
            ]);
            $sorok[] = "⚠ {$h['programok']} program válik KATEGÓRIA NÉLKÜLIVÉ" . ($reszlet ? ' (ebből ' . implode(', ', $reszlet) . ')' : '')
                . '. A programok megmaradnak, de kategória nélkül nem hagyhatók jóvá, és a programkereső kategória-szűrőjében nem jelennek meg — kézzel kell új kategóriát adni nekik.';
        }
        if ($h['tovabbi']) {
            $sorok[] = "{$h['tovabbi']} programról lekerül ez mint további kategória (a programok megmaradnak).";
        }
        if ($h['programgazdak']) {
            $sorok[] = "{$h['programgazdak']} programgazda ebbe a kategóriába többé nem küldhet be.";
        }
        if ($h['gazdak']) {
            $sorok[] = "{$h['gazdak']} kategóriagazdától elvész ez a kategória (akinek ez volt az egyetlen, semmit nem fog látni).";
        }
        if ($this->extraFields() !== []) {
            $sorok[] = 'A kategória extra űrlapmezői a kódban maradnak; a nyitólap piros figyelmeztetéssel jelzi, hogy gazdátlanok.';
        }
        $sorok[] = 'A törlés nem vonható vissza.';

        return implode("\n\n", $sorok);
    }
}
