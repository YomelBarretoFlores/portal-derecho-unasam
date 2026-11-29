<?php

namespace App\Services;

use App\Models\Articulo;
use App\Models\Revista;
use App\Models\RevistaNumero;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RevistaService
{
    /** Request attribute that remembers the public journal record. */
    private const MEMORIA = 'revista.publica';

    /**
     * The public journal record, loaded once per request.
     *
     * The controller, the header and the sidebar all ask for it; without the
     * memo it ran two or three times per page, four queries each. It is
     * remembered on the REQUEST, not on the process: a process-wide memo
     * (once()) leaked one request's record into the next in the suite and in
     * any persistent server.
     */
    public function revistaPublica(): ?Revista
    {
        $peticion = app()->bound('request') ? app('request') : null;

        if ($peticion?->attributes->has(self::MEMORIA)) {
            return $peticion->attributes->get(self::MEMORIA);
        }

        $revista = Revista::query()
            ->publica()
            ->with([
                'media',
                'contactos',
                'miembros' => fn ($query) => $query->activos()->ordenados(),
            ])
            ->first();

        $peticion?->attributes->set(self::MEMORIA, $revista);

        return $revista;
    }

    public function articulos(RevistaNumero $numero, ?string $q = null, ?string $categoria = null): LengthAwarePaginator
    {
        return Articulo::query()->publicados()
            ->where('revista_numero_id', $numero->id)
            ->with('media')
            ->when($categoria, fn ($query) => $query->where('categoria', $categoria))
            ->when($q, fn ($query) => $query->where(fn ($search) => $search
                ->where('titulo', 'like', "%{$q}%")
                ->orWhere('resumen', 'like', "%{$q}%")))
            ->orderBy('orden')->orderBy('fecha')
            ->paginate(12)->withQueryString();
    }
}
