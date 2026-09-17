<?php

namespace App\Models;

use App\Models\Concerns\HasEditorialWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class RevistaPolitica extends Model
{
    use HasEditorialWorkflow;

    protected $table = 'revista_politicas';

    protected $fillable = ['revista_id', 'grupo', 'titulo', 'slug', 'resumen', 'contenido', 'orden', 'estado_editorial'];

    /**
     * Los cuatro grupos de la página índice, en el orden en que se leen.
     *
     * Están pensados como preguntas del lector, no como el organigrama de una
     * comisión: qué le pasa a mi manuscrito · cómo se comporta esta revista ·
     * qué puedo hacer con lo publicado · qué se espera de mí.
     */
    public const GRUPOS = [
        'proceso' => 'Proceso editorial',
        'etica' => 'Ética e integridad',
        'acceso' => 'Acceso y derechos',
        'autores' => 'Compromisos del autor',
    ];

    public function revista(): BelongsTo
    {
        return $this->belongsTo(Revista::class);
    }

    /**
     * Publicada Y con texto.
     *
     * Lo segundo no es redundante: una política publicada sin cuerpo cuenta
     * como sección incumplida ante un evaluador de indexación —entra, no
     * encuentra nada y lo apunta—, así que es peor que no tenerla. El
     * formulario ya exige el texto para poder publicar; esto es el cinturón por
     * si alguien publica desde otro sitio.
     */
    public function scopePublicadas(Builder $query): Builder
    {
        return $query->where('estado_editorial', 'published')
            ->whereNotNull('contenido')
            ->where('contenido', '!=', '');
    }

    public function getNombreGrupoAttribute(): string
    {
        return self::GRUPOS[$this->grupo] ?? 'Otras políticas';
    }

    /**
     * Vacío, y esto importa: lo que devuelve este método NO son campos
     * obligatorios, son columnas BOOLEANAS que el flujo editorial pone a
     * true/false para reflejar el estado (el «publicado» de los modelos
     * antiguos). Devolver aquí 'contenido' hacía que cada guardado de una
     * política publicada machacara su texto con un 1.
     *
     * La exigencia de tener texto para publicar vive donde corresponde: en la
     * validación del formulario y en el scope publicadas().
     */
    protected function editorialPublicationAttributes(): array
    {
        return [];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $politica) => $politica->slug ??= Str::slug($politica->titulo));
    }
}
