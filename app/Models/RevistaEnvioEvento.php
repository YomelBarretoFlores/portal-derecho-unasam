<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use RuntimeException;

/**
 * Una línea del expediente de un manuscrito. Se escribe una vez y no se toca.
 *
 * Lo que distingue esta tabla del campo «estado» es que aquí nada se pisa: el
 * estado dice dónde está el manuscrito hoy, la bitácora dice cómo llegó. Es lo
 * que permite responder a lo que pregunta un autor —cuándo lo mandé, cuántas
 * veces me observaron, quién lo aceptó y qué día— sin tener que fiarse de la
 * memoria de nadie.
 */
class RevistaEnvioEvento extends Model
{
    /**
     * Sin updated_at: una fila que nunca se actualiza no necesita la columna, y
     * no tenerla es una manera más de que nadie lo intente.
     */
    public const UPDATED_AT = null;

    /**
     * Lo que el autor lee de cada evento.
     *
     * Son los rótulos públicos, no los internos: «Manuscrito no aceptado» y no
     * «rechazado». Decir que un trabajo «no fue aceptado» es lo mismo y trata
     * mejor a quien lo lee, que es lo que uno esperaría de una revista.
     *
     * @var array<string, string>
     */
    public const TIPOS = [
        'envio_recibido' => 'Manuscrito recibido',
        'verificacion_iniciada' => 'Verificación documental iniciada',
        'observado' => 'Manuscrito observado',
        'correccion_recibida' => 'Corrección recibida',
        'revision_editorial_iniciada' => 'En revisión editorial',
        'revision_pares_iniciada' => 'Enviado a revisión por pares',
        'dictamen_registrado' => 'Dictamen de arbitraje recibido',
        'aceptado' => 'Manuscrito aceptado',
        'rechazado' => 'Manuscrito no aceptado',
        'publicado' => 'Manuscrito publicado',
        'correccion_manual' => 'Corrección administrativa del estado',
    ];

    protected $table = 'revista_envio_eventos';

    protected $fillable = [
        'revista_envio_id', 'tipo', 'de_estado', 'a_estado',
        'actor_type', 'actor_id', 'actor_nombre',
        'nota_publica', 'nota_interna', 'visible_para_autor', 'ocurrido_en',
    ];

    protected $casts = [
        'visible_para_autor' => 'boolean',
        'ocurrido_en' => 'datetime',
        'created_at' => 'datetime',
    ];

    /**
     * La nota interna no sale del modelo por descuido.
     *
     * Está en $hidden por lo mismo que «observaciones_internas» en el envío: un
     * toArray() en una vista, un json() en una respuesta, y lo que el editor
     * escribió para sus compañeros acaba delante del autor.
     *
     * @var array<int, string>
     */
    protected $hidden = ['nota_interna'];

    protected static function booted(): void
    {
        /*
         * Solo se añade. Nunca se corrige, nunca se borra.
         *
         * Un historial que se puede editar no prueba nada: si un evento
         * equivocado se puede reescribir, ninguno de los demás vale como
         * constancia. Lo que se hace con una decisión errónea es registrar la
         * corrección —queda el error y queda la enmienda, como en cualquier
         * libro de actas—, y para eso está la acción «Corregir estado» del
         * panel.
         *
         * La política dice lo mismo para Filament; esto lo dice para cualquier
         * código que pase por el modelo, incluida una consola descuidada.
         */
        static::updating(function (): never {
            throw new RuntimeException('La bitácora de un envío no se modifica: solo se añaden eventos.');
        });

        static::deleting(function (): never {
            throw new RuntimeException('Un evento de la bitácora no se borra: es constancia de lo ocurrido.');
        });
    }

    public function envio(): BelongsTo
    {
        return $this->belongsTo(RevistaEnvio::class, 'revista_envio_id');
    }

    /** Quién lo hizo: un editor, el propio autor, o nadie si lo hizo el sistema. */
    public function actor(): MorphTo
    {
        return $this->morphTo();
    }

    public function getEtiquetaAttribute(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    /**
     * El nombre que se enseña, con la copia como red.
     *
     * Se prefiere el nombre copiado el día del evento: si el editor que decidió
     * ya no está en la facultad y su usuario se borró, la relación devuelve
     * null y el expediente diría «decidido por: nadie».
     *
     * Los dos campos que se consultan son los de cada identidad: «name» en un
     * usuario del panel, «nombre_completo» en una cuenta de autor.
     */
    public function getActorParaMostrarAttribute(): ?string
    {
        return $this->actor_nombre
            ?: ($this->actor?->getAttribute('name') ?? $this->actor?->getAttribute('nombre_completo'));
    }
}
