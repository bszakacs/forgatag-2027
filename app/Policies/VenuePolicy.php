<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Venue;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Helyszínek (Tartalom → Helyszínek, PROMPT-23): közös törzsadat, ugyanaz a kör, mint a térkép-szerkesztőnél
 * (UserRole::canEditVenues — szuperadmin, koordinátor). A kategóriagazda NEM: a helyszín nem kategóriához kötött.
 * Törlés: lásd Venue::torlesAkadaly() — programos vagy termes helyszín nem törölhető (az ok a gomb súgójában).
 */
class VenuePolicy extends Policy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canEditVenues();
    }

    public function view(User $user, Model $record): bool
    {
        return $user->role->canEditVenues();
    }

    public function create(User $user): bool
    {
        return $user->role->canEditVenues();
    }

    public function update(User $user, Model $record): bool
    {
        return $user->role->canEditVenues();
    }

    public function delete(User $user, Model $record): bool|Response
    {
        if (! $user->role->canEditVenues()) {
            return false;
        }
        /** @var Venue $record */
        $ok = $record->torlesAkadaly();

        return $ok === null ? true : Response::deny($ok);
    }
}
