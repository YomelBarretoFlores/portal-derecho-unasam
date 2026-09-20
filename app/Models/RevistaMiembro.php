<?php

namespace App\Models;

use App\Support\Paises;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevistaMiembro extends Model
{
    public const GRUPOS = [
        'director_fundador' => 'Dirección fundadora',
        'editores' => 'Editores',
        'comite_editorial' => 'Comité editorial',
        'consejo_cientifico' => 'Consejo científico',
        'consejo_revisores' => 'Consejo de revisores',
        'correctores_estilo' => 'Correctores de estilo',
        'asistentes_editoriales' => 'Asistentes editoriales',
    ];

    protected $table = 'revista_miembros';

    protected $fillable = [
        'revista_id',
        'grupo',
        'grado',
        'nombre',
        'afiliacion',
        'pais',
        'orcid',
        'email',
        'orden',
        'activo',
    ];

    protected $casts = [
        'orden' => 'integer',
        'activo' => 'boolean',
    ];

    /**
     * El país se guarda siempre con la ortografía del catálogo.
     *
     * Aquí es donde de verdad hacía falta: en esta tabla convivían «USA» y
     * «United Kingdom» con el resto de los países escritos en español. El
     * desplegable del panel lo evita de ahora en adelante, pero el mutador lo
     * garantiza también para lo que se escriba desde una consola o un seeder.
     */
    protected function pais(): Attribute
    {
        return Attribute::make(
            set: fn (?string $valor): ?string => Paises::normaliza($valor),
        );
    }

    public function revista(): BelongsTo
    {
        return $this->belongsTo(Revista::class);
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function scopeOrdenados(Builder $query): Builder
    {
        return $query
            ->orderByRaw("case grupo
                when 'director_fundador' then 1
                when 'editores' then 2
                when 'comite_editorial' then 3
                when 'consejo_cientifico' then 4
                when 'consejo_revisores' then 5
                when 'correctores_estilo' then 6
                when 'asistentes_editoriales' then 7
                else 8 end")
            ->orderBy('orden')
            ->orderBy('nombre');
    }

    public function getGrupoLabelAttribute(): string
    {
        return self::GRUPOS[$this->grupo] ?? $this->grupo;
    }
}
