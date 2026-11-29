<?php

namespace App\Models;

use App\Enums\EditorialStatus;
use App\Models\Concerns\HasEditorialWorkflow;
use App\Models\Concerns\ResuelveMedios;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Docente extends Model implements HasMedia
{
    use HasEditorialWorkflow, InteractsWithMedia, ResuelveMedios;

    public const ESTADOS_REVISION = [
        'pending' => 'Pendiente de revisión',
        'verified' => 'Verificado',
    ];

    protected $fillable = [
        'name',
        'slug',
        'area',
        'grado',
        'categoria',
        'dedicacion',
        'condicion',
        'cargo',
        'orden_autoridad',
        'consejo_facultad',
        'fecha_ingreso',
        'grados_academicos',
        'resena',
        'email_institucional',
        'orcid',
        'google_scholar_url',
        'cti_vitae_url',
        'perfil_academico_url',
        'publicaciones',
        'estado_revision',
        'documento_fuente',
        'observaciones_revision',
        'foto_url_respaldo',
        'orden',
        'activo',
        'estado_editorial',
    ];

    protected $casts = [
        'orden' => 'integer',
        'activo' => 'boolean',
        'publicaciones' => 'array',
        'grados_academicos' => 'array',
        'fecha_ingreso' => 'date',
        'orden_autoridad' => 'integer',
        'consejo_facultad' => 'boolean',
    ];

    /** Category keys used by the public filter and the panel. */
    public const CATEGORIAS = [
        'principal' => 'Principales',
        'asociado' => 'Asociados',
        'auxiliar' => 'Auxiliares',
    ];

    public function scopeActivos(Builder $query): Builder
    {
        return $query->publicos()->orderBy('orden')->orderBy('name');
    }

    public function scopePublicos(Builder $query): Builder
    {
        return $query
            ->where('activo', true)
            ->where('estado_revision', 'verified');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Iniciales para el avatar: 1ª letra del nombre + 1ª del último apellido,
     * descartando el título (Dr./Dra./Mg.).
     */
    /**
     * Category key from the free-text category: "Docente principal
     * nombrado" -> principal, "Docente asociada" -> asociado, "Docente
     * ordinaria auxiliar" -> auxiliar. Null when none applies.
     */
    public static function claveDeCategoria(?string $categoria): ?string
    {
        $texto = Str::of((string) $categoria)->ascii()->lower();

        foreach (['principal', 'asociad' => 'asociado', 'auxiliar'] as $raiz => $clave) {
            $raiz = is_int($raiz) ? $clave : $raiz;
            if ($texto->contains($raiz)) {
                return $clave;
            }
        }

        return null;
    }

    public function getCategoriaClaveAttribute(): ?string
    {
        return self::claveDeCategoria($this->categoria);
    }

    public function getInicialesAttribute(): string
    {
        $sinTitulo = Str::of($this->name ?? '')
            ->replaceMatches('/^(Dr\.|Dra\.|Mg\.)\s+/', '')
            ->trim();

        $palabras = $sinTitulo->explode(' ');
        $iniciales = Str::substr($palabras->first(), 0, 1).Str::substr($palabras->last(), 0, 1);

        return Str::upper($iniciales);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('foto')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(240)
            ->height(240)
            ->nonQueued();
    }

    /**
     * Retrato publicado.
     *
     * Manda lo que se administre desde el panel —el archivo subido, y si no
     * la dirección de respaldo—, y solo cuando no hay ninguna de las dos se
     * recurre a la fotografía institucional documentada en config/docentes.
     *
     * Antes el orden era el inverso, y tenía su motivo: sin disco persistente
     * las filas de media sobreviven al despliegue y los archivos no, así que
     * un retrato subido dejaba una imagen rota. Eso ya no hace falta
     * resolverlo invirtiendo la prioridad, porque ResuelveMedios comprueba
     * que el archivo siga existiendo antes de usarlo. Lo que sí hacía falta
     * era que una foto nueva, subida a conciencia, se viera.
     */
    public function fotoPublicaUrl(string $conversion = ''): string
    {
        if ($this->archivoSubidoDisponible('foto')) {
            return $this->getFirstMediaUrl('foto', $conversion);
        }

        if (filled($this->foto_url_respaldo)) {
            return (string) $this->foto_url_respaldo;
        }

        $documentada = config('docentes.fotos_institucionales.'.$this->slug);

        return filled($documentada) && is_file(public_path($documentada))
            ? '/'.ltrim($documentada, '/')
            : '';
    }

    protected static function booted(): void
    {
        static::creating(function (self $docente): void {
            $docente->slug ??= self::uniqueSlug($docente->name);
        });

        static::saving(function (self $docente): void {
            if (in_array($docente->estado_editorial, [EditorialStatus::Verified->value, EditorialStatus::Published->value], true)
                && blank($docente->documento_fuente)) {
                throw ValidationException::withMessages([
                    'estado_editorial' => 'Registra el documento fuente antes de verificar o publicar el perfil.',
                ]);
            }

            $docente->estado_revision = in_array($docente->estado_editorial, [EditorialStatus::Verified->value, EditorialStatus::Published->value], true)
                ? 'verified'
                : 'pending';

            if (! $docente->activo) {
                return;
            }

            $missing = collect([
                'name' => $docente->name,
                'slug' => $docente->slug,
                'categoria' => $docente->categoria,
                'dedicacion' => $docente->dedicacion,
                'resena' => $docente->resena,
            ])->filter(fn (mixed $value): bool => blank($value))->keys();

            if ($docente->estado_revision !== 'verified' || $missing->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'activo' => $docente->estado_revision !== 'verified'
                        ? 'El perfil debe estar verificado antes de publicarse.'
                        : 'Antes de publicar completa: '.$missing->implode(', ').'.',
                ]);
            }
        });
    }

    protected function editorialPublicationAttributes(): array
    {
        return ['activo'];
    }

    protected function resolveInitialEditorialStatus(): string
    {
        if ($this->activo && $this->estado_revision !== 'verified') {
            throw ValidationException::withMessages([
                'activo' => 'El perfil debe estar verificado antes de publicarse.',
            ]);
        }

        if ($this->activo && $this->estado_revision === 'verified') {
            return EditorialStatus::Published->value;
        }

        if ($this->estado_revision === 'verified') {
            return EditorialStatus::Verified->value;
        }

        return filled($this->documento_fuente)
            ? EditorialStatus::Pending->value
            : EditorialStatus::Draft->value;
    }

    private static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'docente';
        $slug = $base;
        $suffix = 2;

        while (self::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
