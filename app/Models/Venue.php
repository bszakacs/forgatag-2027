<?php

namespace App\Models;

use App\Enums\MapZone;
use App\Models\Scopes\ProgramScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venue extends Model
{
    protected $fillable = [
        'slug', 'name', 'name_ro', 'short_name', 'address', 'address_ro',
        'gps_lat', 'gps_lng', 'gps_approximate', 'aliases', 'parent_id',
        'map_zone', 'map_x', 'map_y', 'map_no', 'map_edge', 'map_bearing', 'map_set_at',
    ];

    protected function casts(): array
    {
        return [
            'gps_approximate' => 'boolean',
            'aliases' => 'array',
            'map_zone' => MapZone::class,
            'map_edge' => 'boolean',
            'map_set_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // A felület (policy) mellett a modell is őrzi: programos / termes helyszín más úton se törlődjön csendben.
        static::deleting(function (self $v): void {
            if ($ok = $v->torlesAkadaly()) {
                throw new \RuntimeException($ok);
            }
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function programItems(): HasMany
    {
        return $this->hasMany(ProgramItem::class);
    }

    /** Van-e SAJÁT jelölője a térképen (rajta vagy a szélén). A terem a szülőéét kapja — lásd Terkep::jeloloje. */
    public function vanPozicio(): bool
    {
        return $this->map_no !== null && ($this->map_edge || ($this->map_x !== null && $this->map_y !== null));
    }

    /**
     * Miért NEM törölhető (null = törölhető). Konzervatív (PROMPT-23): a programos helyszín törlése a programot helyszín
     * nélkül hagyná (a publikus lapon is), a termes helyszíné a termeket önállóvá tenné — egyik se történjen meg csendben.
     * A sor-szintű szűkítés nélkül számol (a törlés mindenkit érint).
     */
    public function torlesAkadaly(): ?string
    {
        $programok = ProgramItem::withoutGlobalScope(ProgramScope::class)->where('venue_id', $this->id);
        $db = (clone $programok)->count();
        if ($db > 0) {
            $teszt = (clone $programok)->where('is_test', true)->count();

            return "Nem törölhető: {$db} program tartozik hozzá" . ($teszt ? " (ebből {$teszt} tesztprogram — a Beállítások → Tesztadatok törlése után ezek eltűnnek)" : '')
                . '. Előbb tedd át a programokat másik helyszínre.';
        }
        $termek = $this->children()->count();
        if ($termek > 0) {
            return "Nem törölhető: {$termek} terme / alhelyszíne van. Előbb tedd át vagy töröld azokat.";
        }

        return null;
    }
}
