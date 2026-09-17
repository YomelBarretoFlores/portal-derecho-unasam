<?php

namespace App\Policies;

use App\Models\User;

/**
 * La bitácora se lee y se añade, nunca se corrige ni se borra.
 *
 * Es la misma forma que tiene ContentAuditPolicy, y por el mismo motivo: un
 * registro que se puede editar deja de servir como registro. Si un evento
 * equivocado pudiera reescribirse, ninguno de los demás probaría nada.
 *
 * Los eventos no se crean desde el panel a mano: los escribe BitacoraDeEnvios
 * cuando se toma una decisión, para que mover el estado y dejar constancia sean
 * siempre la misma operación. Por eso «create» también está en falso — una fila
 * escrita a mano sería un evento sin decisión detrás.
 */
class RevistaEnvioEventoPolicy
{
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
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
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
