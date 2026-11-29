<?php

namespace App\Models;

use App\Models\Concerns\HasEditorialWorkflow;
use App\Models\Concerns\ResuelveMedios;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Revista extends Model implements HasMedia
{
    use HasEditorialWorkflow, InteractsWithMedia, ResuelveMedios;

    public const RESOLUTION_PUBLIC_PATH = 'docs/revista/resolucion-creacion-v1.pdf';

    /**
     * Tipos de trabajo que la revista declara aceptar.
     *
     * Vive aquí y no dentro del formulario de Filament porque lo lee también la
     * web: escrita en dos sitios, la lista acabaría diciendo una cosa en el
     * panel y otra en la página. Latindex pide que esté publicada, no solo
     * guardada.
     *
     * Ojo con una cosa: RevistaEnvio::TIPOS es otra lista —la de lo que el
     * autor elige al mandar su manuscrito— y usa claves distintas («revision»,
     * «ensayo»). Los rótulos sí coinciden, que es lo que lee una persona; las
     * claves convendría unificarlas el día que alguien toque el flujo de
     * envíos, y hoy es barato porque todavía no hay ni un envío registrado.
     *
     * @var array<string, string>
     */
    public const TIPOS_CONTRIBUCION = [
        'articulo_original' => 'Artículo de investigación original',
        'articulo_revision' => 'Artículo de revisión',
        'ensayo_academico' => 'Ensayo académico',
        'resena' => 'Reseña',
    ];

    /**
     * Logo que viaja en el repositorio. Es la red de seguridad, no la
     * fuente: manda lo que haya en el panel.
     */
    public const LOGO_PUBLIC_PATH = 'img/revista/logo-derecho-y-cultura.jpg';

    /**
     * El mismo logo, reducido, para donde se pinta pequeño.
     *
     * El original mide 1254x1254 y pesa 159 KB, y la portada de la revista lo
     * enseña en un cuadro de 80x80: el navegador se descargaba ciento cincuenta
     * kilobytes de más para no usarlos. Esta versión ocupa 6 KB.
     */
    public const LOGO_MINIATURA_PUBLIC_PATH = 'img/revista/logo-derecho-y-cultura-160.jpg';

    /**
     * Ilustración de fondo de las cabeceras del micrositio.
     *
     * La ruta no la lee PHP para pintarla —de eso se encarga la hoja de
     * estilos, que además sirve el WebP a quien lo admita—, pero sí la prueba
     * que comprueba que el archivo viaja en el repositorio. Si alguien la
     * borra, la cabecera se queda en granate liso y nadie se entera.
     */
    public const FONDO_CABECERA_PUBLIC_PATH = 'img/revista/fondo-cabecera.jpg';

    /**
     * Masthead banner shown on top of every journal page. Its text (logo,
     * accreditation, peer review, frequency) is drawn into the image, so the
     * header repeats it as alt text.
     */
    public const BANNER_PUBLIC_PATH = 'img/revista/banner-derecho-y-cultura.jpg';

    protected $fillable = [
        'nombre', 'nombre_corto', 'presentacion', 'enfoque_alcance', 'unidad_responsable',
        'resolucion_numero', 'resolucion_fecha', 'resolucion_resumen',
        'periodicidad', 'modalidad', 'idiomas', 'tipos_contribucion',
        'sistema_arbitraje', 'norma_citacion', 'normas_publicacion', 'normas_ficha',
        'issn', 'contacto_email', 'activo', 'publicado',
        'contenido_politicas', 'contenido_sobre', 'contenido_indexacion',
        'contenido_privacidad', 'contenido_preservacion', 'introduccion_envios',
        'facebook_url', 'whatsapp_url',
        'logo_url_respaldo', 'resolucion_url_respaldo',
        'estado_editorial',
    ];

    protected $casts = [
        'resolucion_fecha' => 'date',
        'idiomas' => 'array',
        'normas_ficha' => 'array',
        'tipos_contribucion' => 'array',
        'activo' => 'boolean',
        'publicado' => 'boolean',
    ];

    public function numeros(): HasMany
    {
        return $this->hasMany(RevistaNumero::class);
    }

    public function miembros(): HasMany
    {
        return $this->hasMany(RevistaMiembro::class);
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(RevistaDocumento::class);
    }

    public function avisos(): HasMany
    {
        return $this->hasMany(RevistaAviso::class);
    }

    public function contactos(): HasMany
    {
        return $this->hasMany(RevistaContacto::class);
    }

    public function lineasInvestigacion(): HasMany
    {
        return $this->hasMany(RevistaLineaInvestigacion::class);
    }

    public function envios(): HasMany
    {
        return $this->hasMany(RevistaEnvio::class);
    }

    public function scopePublica(Builder $query): Builder
    {
        return $query->where('activo', true)->where('publicado', true);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
        $this->addMediaCollection('resolucion')->singleFile()->acceptsMimeTypes(['application/pdf']);
    }

    public function getResolutionUrlAttribute(): string
    {
        return $this->resolverMedia(
            'resolucion',
            (string) $this->resolucion_url_respaldo,
            self::rutaDelRepositorio(self::RESOLUTION_PUBLIC_PATH),
        );
    }

    /**
     * El nombre sin la parte que la cabecera ya dice.
     *
     * «nombre» es el nombre registral completo —«Derecho y Cultura, Revista
     * Científica de Derecho y Antropología Jurídica»— y «nombre_corto» es el
     * que encabeza la portada y va en la pastilla junto al logo. Usar el
     * completo como subtítulo escribía el nombre de la revista tres veces
     * seguidas en la misma cabecera, una debajo de la otra. Lo señaló la
     * editora: «debajo de derecho y cultura otra vez Derecho y Cultura».
     *
     * Aquí se quita el prefijo y queda solo lo que añade: «Revista Científica
     * de Derecho y Antropología Jurídica». Si el nombre completo no empieza
     * por el corto, no hay nada que quitar y se devuelve entero; si al quitarlo
     * no queda nada, se devuelve null y la cabecera no dibuja subtítulo, que
     * es mejor que repetirse.
     */
    public function getSubtituloAttribute(): ?string
    {
        $completo = trim((string) $this->nombre);
        $corto = trim((string) $this->nombre_corto);

        if ($completo === '') {
            return null;
        }

        if ($corto === '' || ! Str::startsWith(Str::lower($completo), Str::lower($corto))) {
            return $completo;
        }

        // Los separadores que de hecho se usan al escribir el nombre largo:
        // coma, dos puntos, punto y las tres rayas.
        $resto = ltrim(mb_substr($completo, mb_strlen($corto)), " \t,.:;\u{2013}\u{2014}-");

        return $resto !== '' ? Str::ucfirst($resto) : null;
    }

    /**
     * Logo de la revista.
     *
     * Existía el campo en el panel, existía la colección en el modelo, y la
     * portada de la revista pintaba un archivo fijo del repositorio sin
     * mirarlos. Subir un logo nuevo no cambiaba nada en el sitio.
     */
    public function getLogoUrlAttribute(): string
    {
        return $this->resolverMedia(
            'logo',
            (string) $this->logo_url_respaldo,
            self::rutaDelRepositorio(self::LOGO_PUBLIC_PATH),
        );
    }

    /**
     * Fondo de las cabeceras, solo si la dirección subió uno propio.
     *
     * Devuelve cadena vacía cuando no hay nada subido, y eso es deliberado: la
     * ilustración que viaja en el repositorio la pone la hoja de estilos, que
     * puede ofrecer WebP y JPEG a la vez. Aquí solo se resuelve el relevo.
     */
    public function getFondoCabeceraUrlAttribute(): string
    {
        return $this->resolverMedia('fondo_cabecera');
    }

    /**
     * El logo en pequeño: la conversión si se subió uno, y si no el reducido.
     *
     * Va aparte de getLogoUrlAttribute porque el logo grande sigue haciendo
     * falta: es el que se manda como og:image cuando alguien comparte la
     * revista, y ahí una miniatura de 160 px se ve mal.
     */
    public function getLogoMiniaturaUrlAttribute(): string
    {
        if ($this->archivoSubidoDisponible('logo') && $this->getFirstMedia('logo')?->hasGeneratedConversion('thumb')) {
            return $this->getFirstMediaUrl('logo', 'thumb');
        }

        // Con un logo puesto por URL externa no hay nada que reducir: se
        // devuelve tal cual, que es mejor que enseñar el del repositorio.
        if (filled($this->logo_url_respaldo)) {
            return (string) $this->logo_url_respaldo;
        }

        if ($this->archivoSubidoDisponible('logo')) {
            return $this->getFirstMediaUrl('logo');
        }

        return self::rutaDelRepositorio(self::LOGO_MINIATURA_PUBLIC_PATH);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(160)
            ->height(160)
            ->performOnCollections('logo')
            ->nonQueued();
    }

    /**
     * Dirección RELATIVA de un archivo que viaja con la aplicación.
     *
     * No se usa asset() a propósito. Estas dos direcciones acaban guardadas en
     * la caché de contenido público, y asset() las construye con el dominio de
     * quien provocó el guardado. Basta con que la caché se caliente desde una
     * consola —o desde otro puerto— para que todos los visitantes reciban una
     * dirección que no existe: aquí el logo salía apuntando a
     * «http://localhost:8000» y en el navegador se veía el icono de imagen
     * rota.
     *
     * Relativa siempre es correcta: el archivo se sirve desde el mismo dominio
     * que la página, sea cual sea. Es el mismo arreglo que se hizo con el disco
     * público de los archivos subidos.
     */
    private static function rutaDelRepositorio(string $ruta): string
    {
        return '/'.ltrim($ruta, '/');
    }

    protected static function booted(): void
    {
        static::creating(function (): void {
            if (static::query()->exists()) {
                throw ValidationException::withMessages(['nombre' => 'El portal administra una única ficha de revista.']);
            }
        });

        static::saving(function (Revista $revista): void {
            if (! $revista->publicado) {
                return;
            }

            $required = [
                'nombre' => 'nombre oficial',
                'nombre_corto' => 'nombre corto',
                'presentacion' => 'presentación',
                'unidad_responsable' => 'unidad responsable',
                'resolucion_numero' => 'número de resolución',
                'resolucion_fecha' => 'fecha de resolución',
                'resolucion_resumen' => 'resumen de la resolución',
                'periodicidad' => 'periodicidad',
                'contacto_email' => 'correo de contacto',
            ];

            foreach ($required as $field => $label) {
                if (blank($revista->{$field})) {
                    throw ValidationException::withMessages([$field => "El campo {$label} es obligatorio para publicar la revista."]);
                }
            }
        });
    }

    protected function editorialPublicationAttributes(): array
    {
        return ['activo', 'publicado'];
    }
}
