<?php

namespace App\Models;

use App\Support\Paises;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

class RevistaEnvio extends Model
{
    public const ESTADOS = ['recibido' => 'Recibido', 'verificacion_documental' => 'Verificación documental', 'observado' => 'Observado', 'correccion_recibida' => 'Corrección recibida', 'revision_editorial' => 'Revisión editorial', 'revision_pares' => 'Revisión por pares', 'aceptado' => 'Aceptado', 'rechazado' => 'Rechazado', 'publicado' => 'Publicado'];

    /**
     * Estados en los que el autor todavía puede subir una versión corregida.
     * Fuera de esta lista el envío ya salió del circuito de correcciones
     * (aceptado, rechazado o publicado) y no debe volver a la cola editorial.
     *
     * @var array<int, string>
     */
    /**
     * Fases que se enseñan al público, y qué estados internos cubre cada una.
     *
     * La tira del flujo editorial salía de una lista escrita a mano que no
     * coincidía con los estados reales: anunciaba «Respuesta por correo», que
     * no es una fase sino algo que ocurre entre fases, y se dejaba fuera
     * «Revisión editorial», que sí lo es. Un autor cuyo manuscrito estuviera en
     * revisión editorial consultaba su envío, leía esa fase, y no la encontraba
     * en el diagrama.
     *
     * Derivarlo de aquí obliga a que el diagrama y la consulta digan lo mismo
     * siempre, y un estado nuevo sin fase asignada rompe el test.
     *
     * @var array<string, array<int, string>>
     */
    public const FASES_PUBLICAS = [
        'Recepción' => ['recibido'],
        'Verificación documental' => ['verificacion_documental'],
        'Corrección' => ['observado', 'correccion_recibida'],
        'Revisión editorial' => ['revision_editorial'],
        'Revisión por pares' => ['revision_pares'],
        'Decisión' => ['aceptado', 'rechazado', 'publicado'],
    ];

    /**
     * La fase pública a la que pertenece un estado interno, si alguna.
     *
     * Es lo que permite que la consulta del autor y el diagrama de «Envíos»
     * se dibujen con la misma pieza: la consulta no inventa su posición, la
     * busca en la misma tabla de la que sale el diagrama. Devuelve null si el
     * estado no cae en ninguna fase, y entonces la línea se pinta sin marcar
     * en vez de señalar una fase equivocada. El test de coherencia impide que
     * ese null llegue a ocurrir con un estado real.
     */
    public static function fasePublica(string $estado): ?string
    {
        foreach (self::FASES_PUBLICAS as $fase => $estados) {
            if (in_array($estado, $estados, true)) {
                return $fase;
            }
        }

        return null;
    }

    public const ESTADOS_ADMITEN_CORRECCION = ['observado'];

    /**
     * Estados que pone el sistema solo, y que por eso NO son acciones.
     *
     * «recibido» lo escribe RevistaSubmissionService::create() cuando llega un
     * manuscrito y «correccion_recibida», addCorrection() cuando llega una
     * versión nueva. Los dos los provoca el autor, no una decisión editorial:
     * ofrecerlos como botón en el panel invitaría a fingir que ha llegado algo
     * que no ha llegado.
     *
     * @var array<int, string>
     */
    public const ESTADOS_DEL_SISTEMA = ['recibido', 'correccion_recibida'];

    /**
     * Las decisiones editoriales, una por una, con de dónde pueden salir.
     *
     * Antes el panel tenía un desplegable con los nueve estados. Servía para
     * moverlo, pero no dejaba constancia de nada: ni de quién lo movió, ni de
     * por qué, ni de qué se le dijo al autor. Y permitía saltos que no existen
     * —publicar un manuscrito rechazado— sin que nada lo impidiera.
     *
     * Declarándolas aquí, tres cosas quedan atadas a la vez: el panel dibuja
     * solo los botones que caben en el estado actual, cada botón escribe su
     * evento en la bitácora, y un test comprueba que ningún estado queda
     * inalcanzable ni sin fase pública.
     *
     * «nota_publica» en «obligatoria» donde el autor necesita saber por qué:
     * que te observen o te rechacen sin explicación es justo la queja que este
     * trabajo viene a resolver.
     *
     * @var array<string, array{etiqueta: string, a_estado: string|null, desde: array<int, string>, nota_publica: string, icono: string, color: string}>
     */
    public const ACCIONES_EDITORIALES = [
        'verificacion_iniciada' => [
            'etiqueta' => 'Iniciar verificación',
            'a_estado' => 'verificacion_documental',
            'desde' => ['recibido', 'correccion_recibida'],
            'nota_publica' => 'opcional',
            'icono' => 'heroicon-o-document-magnifying-glass',
            'color' => 'gray',
        ],
        'observado' => [
            'etiqueta' => 'Observar',
            'a_estado' => 'observado',
            'desde' => ['recibido', 'verificacion_documental', 'correccion_recibida', 'revision_editorial', 'revision_pares'],
            'nota_publica' => 'obligatoria',
            'icono' => 'heroicon-o-exclamation-triangle',
            'color' => 'warning',
        ],
        'revision_editorial_iniciada' => [
            'etiqueta' => 'Pasar a revisión editorial',
            'a_estado' => 'revision_editorial',
            'desde' => ['verificacion_documental', 'correccion_recibida'],
            'nota_publica' => 'opcional',
            'icono' => 'heroicon-o-pencil-square',
            'color' => 'gray',
        ],
        'revision_pares_iniciada' => [
            'etiqueta' => 'Enviar a revisión por pares',
            'a_estado' => 'revision_pares',
            'desde' => ['revision_editorial', 'correccion_recibida'],
            'nota_publica' => 'opcional',
            'icono' => 'heroicon-o-users',
            'color' => 'gray',
        ],
        /*
         * Registrar un dictamen NO mueve el estado, y por eso «a_estado» es
         * nulo: un manuscrito sigue en revisión por pares mientras llegan los
         * dictámenes. Existe porque sin él el expediente no podría decirle al
         * autor «se recibieron dos dictámenes», que es parte de lo que pide el
         * cliente. Y no tiene ningún campo para nombrar al árbitro: el
         * arbitraje es ciego y en la tabla no hay dónde escribirlo.
         */
        'dictamen_registrado' => [
            'etiqueta' => 'Registrar dictamen recibido',
            'a_estado' => null,
            'desde' => ['revision_pares'],
            'nota_publica' => 'opcional',
            'icono' => 'heroicon-o-clipboard-document-check',
            'color' => 'info',
        ],
        'aceptado' => [
            'etiqueta' => 'Aceptar',
            'a_estado' => 'aceptado',
            'desde' => ['revision_editorial', 'revision_pares', 'correccion_recibida'],
            'nota_publica' => 'opcional',
            'icono' => 'heroicon-o-check-circle',
            'color' => 'success',
        ],
        'rechazado' => [
            'etiqueta' => 'Rechazar',
            'a_estado' => 'rechazado',
            'desde' => ['recibido', 'verificacion_documental', 'observado', 'correccion_recibida', 'revision_editorial', 'revision_pares'],
            'nota_publica' => 'obligatoria',
            'icono' => 'heroicon-o-x-circle',
            'color' => 'danger',
        ],
        'publicado' => [
            'etiqueta' => 'Marcar como publicado',
            'a_estado' => 'publicado',
            'desde' => ['aceptado'],
            'nota_publica' => 'opcional',
            'icono' => 'heroicon-o-book-open',
            'color' => 'success',
        ],
    ];

    /**
     * Las acciones que caben desde el estado actual.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function accionesDesde(string $estado): array
    {
        return array_filter(
            self::ACCIONES_EDITORIALES,
            fn (array $accion): bool => in_array($estado, $accion['desde'], true),
        );
    }

    /**
     * Lo que el autor elige al mandar su manuscrito.
     *
     * Los rótulos son los mismos que los de Revista::TIPOS_CONTRIBUCION, que es
     * lo que la revista declara aceptar y se publica encima de este formulario.
     * Decían lo mismo con otras palabras —«Revisión» aquí, «Artículo de
     * revisión» allí— y el autor las leía juntas en la misma pantalla. Solo
     * cambian los rótulos: las claves son las de siempre y no se toca ninguna
     * fila guardada.
     */
    public const TIPOS = [
        'articulo_original' => 'Artículo de investigación original',
        'revision' => 'Artículo de revisión',
        'ensayo' => 'Ensayo académico',
        'resena' => 'Reseña',
    ];

    protected $table = 'revista_envios';

    /**
     * Marca de que este cambio de estado viene por el camino bueno.
     *
     * No se persiste: vive solo durante la petición, entre moverEstadoA() y el
     * guardado.
     */
    private bool $estadoAutorizado = false;

    protected $fillable = ['revista_id', 'revista_linea_investigacion_id', 'codigo_seguimiento', 'nombres', 'apellidos', 'documento_identidad', 'afiliacion', 'ciudad', 'pais', 'email_institucional', 'whatsapp', 'orcid', 'tipo_contribucion', 'titulo', 'resumen', 'coautores', 'manuscrito_path', 'carta_path', 'declaracion_path', 'constancia_estilo_path', 'estado', 'observaciones_internas', 'consentimiento_at', 'ip_hash'];

    protected $casts = ['documento_identidad' => 'encrypted', 'whatsapp' => 'encrypted', 'coautores' => 'array', 'consentimiento_at' => 'datetime'];

    protected $hidden = ['documento_identidad', 'whatsapp', 'manuscrito_path', 'carta_path', 'declaracion_path', 'constancia_estilo_path', 'ip_hash'];

    /**
     * Nombre y apellidos juntos, tal como se declararon el día del envío.
     *
     * Mismo criterio que en Autor: separados para citar e indexar, reunidos
     * para dirigirse a la persona. Y se leen de las columnas del envío, nunca
     * de la cuenta: el manuscrito guarda copia de lo que se declaró entonces,
     * y esa copia es lo que lo convierte en evidencia.
     */
    public function getNombreCompletoAttribute(): string
    {
        return trim($this->nombres.' '.($this->apellidos ?? ''));
    }

    /**
     * El país se guarda siempre con la ortografía del catálogo.
     *
     * Mismo criterio y mismo motivo que en Autor: la validación protege el
     * formulario, no la base. Cualquier escritura que no pase por el
     * formulario público volvería a meter «Peru» o «USA», y el recuento de
     * procedencias —que es para lo que sirve tener el dato— contaría aparte lo
     * que es lo mismo. Lo que no reconoce lo deja como está.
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

    /**
     * La cuenta desde la que se envió, si la hubo.
     *
     * Nula en los envíos anónimos anteriores a las cuentas, y nula también si
     * esa cuenta se borra algún día: el manuscrito no se va con ella. Lo que el
     * autor declaró sigue en las columnas de este mismo registro, que es de
     * donde lo lee el panel.
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(Autor::class);
    }

    public function lineaInvestigacion(): BelongsTo
    {
        return $this->belongsTo(RevistaLineaInvestigacion::class, 'revista_linea_investigacion_id');
    }

    public function versiones(): HasMany
    {
        return $this->hasMany(RevistaEnvioVersion::class)->orderBy('numero');
    }

    /**
     * El único camino legítimo para mover el estado de un manuscrito.
     *
     * Se puso un candado porque «estado» es el atributo que toda la bitácora
     * existe para proteger: cada cambio legítimo pasa por
     * BitacoraDeEnvios::aplicar(), que comprueba que la transición quepa, relee
     * la fila con bloqueo y deja constancia de quién decidió y por qué. Sin el
     * candado, un solo ->update(['estado' => …]) en cualquier sitio se salta
     * todo eso y el expediente pasa a mentir por omisión.
     *
     * Se guarda como candado y no sacando «estado» de $fillable por dos
     * razones: la asignación en masa se descarta EN SILENCIO —el cambio no se
     * aplica y nadie se entera—, y además no cubre la asignación directa por
     * propiedad, que es la que uno escribe sin pensar. Esto salta, dice por
     * qué, y cubre las dos.
     */
    public function moverEstadoA(string $estado): void
    {
        $this->estadoAutorizado = true;
        $this->estado = $estado;
    }

    protected static function booted(): void
    {
        static::updating(function (self $envio): void {
            if ($envio->isDirty('estado') && ! $envio->estadoAutorizado) {
                throw new RuntimeException(
                    'El estado de un envío no se cambia a mano: se mueve con BitacoraDeEnvios, '
                    .'que comprueba la transición y deja constancia de quién la decidió.',
                );
            }

            $envio->estadoAutorizado = false;
        });
    }

    /** La bitácora del manuscrito, del primer día al último. */
    public function eventos(): HasMany
    {
        return $this->hasMany(RevistaEnvioEvento::class)->orderBy('ocurrido_en')->orderBy('id');
    }

    /** Solo lo que puede ver su autor: sin notas internas ni movimientos de cocina. */
    public function eventosVisibles(): HasMany
    {
        return $this->eventos()->where('visible_para_autor', true);
    }

    public function getDocumentoEnmascaradoAttribute(): string
    {
        $value = (string) $this->documento_identidad;

        return strlen($value) <= 4 ? str_repeat('*', strlen($value)) : str_repeat('*', strlen($value) - 4).substr($value, -4);
    }

    public function getWhatsappEnmascaradoAttribute(): string
    {
        $value = (string) $this->whatsapp;

        return strlen($value) <= 4 ? str_repeat('*', strlen($value)) : substr($value, 0, 3).str_repeat('*', max(strlen($value) - 6, 3)).substr($value, -3);
    }
}
