<?php

namespace App\Models\Concerns;

use App\Models\Role;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

trait HasRoles
{
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /** Vrai si l'utilisateur possède au moins un des rôles (ou est super_admin). */
    public function hasRole(string ...$codes): bool
    {
        return $this->roles->pluck('code')->intersect(array_merge($codes, ['super_admin']))->isNotEmpty();
    }

    /** Vrai si l'un des rôles de l'utilisateur porte la permission. */
    public function hasPermission(string $code): bool
    {
        if ($this->roles->pluck('code')->contains('super_admin')) {
            return true;
        }

        return $this->roles()
            ->whereHas('permissions', fn ($q) => $q->where('code', $code))
            ->exists();
    }
}
