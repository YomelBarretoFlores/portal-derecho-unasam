<?php

namespace App\Policies;

use App\Models\User;

/**
 * Qué puede hacer el equipo editorial con las cuentas de autor.
 *
 * La regla de fondo: **se miran, no se escriben**. Los datos de una cuenta los
 * declara su dueño y son los que quedan copiados en cada manuscrito; si un
 * editor pudiera reescribirlos estaría cambiando una declaración ajena sin que
 * el autor se entere, y el expediente dejaría de ser evidencia de nada.
 *
 * El borrado sí existe, y solo para el superadministrador: una cuenta guarda
 * DNI y teléfono, y la Ley 29733 reconoce el derecho a que se supriman. Al
 * borrarse, los envíos NO se van con ella —autor_id es nullOnDelete()—: el
 * expediente editorial sobrevive, sin la cuenta detrás.
 */
class AutorPolicy
{
    /** Fuera del equipo editorial no se ve nada; dentro, decide cada método. */
    public function before(User $user): ?bool
    {
        return ($user->isSuperAdmin() || $user->isEditor()) ? null : false;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user): bool
    {
        return true;
    }

    /** Las cuentas las crean las personas desde el portal, nunca el panel. */
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user): bool
    {
        return false;
    }

    public function delete(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function restore(User $user): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
