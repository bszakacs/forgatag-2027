<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Kategóriák (Tartalom → Kategóriák, PROMPT-23): szuperadmin és koordinátor (UserRole::canManageCategories).
 * A kategóriagazda NEM szerkesztheti — az övé csak a saját kategóriájának a PROGRAMJAI.
 * Védett kategória nincs (2026-os döntés); a törlés a programokat nem törli, csak árvásítja — a felület előtte
 * kiírja, hány programot érint (Category::torlesHatasa).
 */
class CategoryPolicy extends Policy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canManageCategories();
    }

    public function view(User $user, Model $record): bool
    {
        return $user->role->canManageCategories();
    }

    public function create(User $user): bool
    {
        return $user->role->canManageCategories();
    }

    public function update(User $user, Model $record): bool
    {
        return $user->role->canManageCategories();
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->role->canManageCategories();
    }

    public function reorder(User $user): bool
    {
        return $user->role->canManageCategories();
    }
}
