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

    public function scopePublicadas(Builder $query): Builder
    {
        return $query->where('estado_editorial', 'published');
    }

    public function getNombreGrupoAttribute(): string
    {
        return self::GRUPOS[$this->grupo] ?? 'Otras políticas';
    }

    protected function editorialPublicationAttributes(): array
    {
        // Para publicar hace falta el cuerpo. Una política vacía publicada es
        // peor que ninguna: el evaluador entra, no encuentra nada y cuenta la
        // sección como incumplida.
        return ['contenido'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $politica) => $politica->slug ??= Str::slug($politica->titulo));
    }
}
