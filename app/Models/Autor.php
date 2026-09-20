<?php

namespace App\Models;

use App\Notifications\Autor\RestablecerContrasena;
use App\Notifications\Autor\VerificarCorreo;
use App\Support\Paises;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/**
 * Quien envía manuscritos a la revista.
 *
 * Deliberadamente NO implementa FilamentUser. El panel exige ese contrato para
 * dejar entrar a nadie, así que aunque un día alguien registrara este modelo en
 * un panel por error, un autor seguiría sin poder acceder. Es la segunda
 * cerradura después del «guard» separado: la primera impide que las sesiones se
 * confundan, esta impide que el modelo sirva para entrar aunque se confundieran.
 *
 * El documento y el WhatsApp se guardan cifrados, igual que en RevistaEnvio, y
 * están en $hidden para que no salgan en un toArray() accidental.
 */
#[Fillable(['nombres', 'apellidos', 'email', 'password', 'documento_identidad', 'afiliacion', 'ciudad', 'pais', 'whatsapp', 'orcid'])]
#[Hidden(['password', 'remember_token', 'documento_identidad', 'whatsapp'])]
class Autor extends Authenticatable implements MustVerifyEmail
{
    use Notifiable;

    protected $table = 'autores';

    /**
     * Los datos que el autor declara y que se COPIAN a cada envío.
     *
     * No es una lista de conveniencia: es el contrato entre la cuenta y el
     * formulario. RevistaSubmissionController valida exactamente estos nombres,
     * así que si aquí se añade o se quita algo hay que mirar allí.
     *
     * @var array<int, string>
     */
    public const CAMPOS_DECLARADOS = [
        'nombres', 'apellidos', 'documento_identidad', 'afiliacion', 'ciudad', 'pais', 'whatsapp', 'orcid',
    ];

    /**
     * Los datos declarados, listos para rellenar el formulario de envío.
     *
     * El correo va aparte porque en el envío se llama «email_institucional» y
     * en la cuenta «email»: son el mismo dato con dos nombres heredados, y
     * renombrar la columna del envío rompería el panel y las consultas.
     *
     * @return array<string, string|null>
     */
    public function datosParaEnvio(): array
    {
        $datos = [];

        foreach (self::CAMPOS_DECLARADOS as $campo) {
            $datos[$campo] = $this->{$campo};
        }

        $datos['email_institucional'] = $this->email;

        return $datos;
    }

    /**
     * El correo se guarda siempre en minúsculas.
     *
     * PostgreSQL —que es lo que corre en producción— distingue mayúsculas al
     * comparar cadenas. Sin esto, «Ana@unasam.edu.pe» y «ana@unasam.edu.pe»
     * son dos filas distintas: el índice único no choca, se crea una segunda
     * cuenta para la misma persona, el aviso que impide averiguar quién tiene
     * cuenta se salta, y quien se registre con una mayúscula no podrá entrar si
     * luego la escribe de otro modo.
     *
     * Normalizando al escribir, el índice único corriente pasa a ser, en la
     * práctica, insensible a mayúsculas, sin SQL específico de cada motor.
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $valor): ?string => $valor === null ? null : self::normalizaCorreo($valor),
        );
    }

    /**
     * El país se guarda siempre con la ortografía del catálogo.
     *
     * Mismo criterio que el correo en minúsculas, y por la misma razón: la
     * validación protege el formulario, no la base. Sin esto, cualquier
     * escritura que no pase por los tres formularios públicos —una consola, un
     * seeder, una importación futura, el panel— vuelve a meter «Peru» o «USA»
     * y ahí se queda para siempre, contándose aparte en cualquier recuento de
     * procedencias. Normalizando al escribir, esa puerta no existe.
     *
     * Lo que no reconoce lo deja como está: inventar un país porque se parece
     * a otro sería peor que no tocarlo.
     */
    protected function pais(): Attribute
    {
        return Attribute::make(
            set: fn (?string $valor): ?string => Paises::normaliza($valor),
        );
    }

    /**
     * La misma normalización, para quien tenga que BUSCAR por correo.
     *
     * Guardar en minúsculas no basta: una consulta con el texto tal como lo
     * tecleó el visitante no encontraría la fila. Todas las búsquedas por
     * correo —entrar, registrarse, recuperar, reenviar— pasan por aquí.
     */
    public static function normalizaCorreo(string $correo): string
    {
        return Str::lower(trim($correo));
    }

    /**
     * Nombre y apellidos juntos, para cuando hay que dirigirse a la persona.
     *
     * Los campos están separados porque una revista cita —«Ramírez Cruz, A.»—
     * y porque los metadatos de cualquier índice los piden aparte. Pero un
     * correo que empieza «Estimada Ana Ramírez Cruz» se lee mejor que uno que
     * trocea el nombre, así que la reunión se hace aquí y no a mano en cada
     * plantilla.
     *
     * Los apellidos pueden faltar en cuentas anteriores a la separación; el
     * trim evita que eso deje un espacio suelto al final.
     */
    public function getNombreCompletoAttribute(): string
    {
        return trim($this->nombres.' '.($this->apellidos ?? ''));
    }

    /** Los manuscritos enviados desde esta cuenta, del más reciente al más antiguo. */
    public function envios(): HasMany
    {
        return $this->hasMany(RevistaEnvio::class)->latest();
    }

    /**
     * Enmascarados para el panel, igual que en RevistaEnvio.
     *
     * Un editor necesita poder cotejar un documento que le dictan por teléfono,
     * no leerlo entero en una tabla. Enseñar el DNI completo de trescientas
     * personas en una lista es exponerlo sin que nadie lo haya pedido.
     */
    public function getDocumentoEnmascaradoAttribute(): string
    {
        $valor = (string) $this->documento_identidad;

        return strlen($valor) <= 4
            ? str_repeat('*', strlen($valor))
            : str_repeat('*', strlen($valor) - 4).substr($valor, -4);
    }

    public function getWhatsappEnmascaradoAttribute(): string
    {
        $valor = (string) $this->whatsapp;

        return strlen($valor) <= 4
            ? str_repeat('*', strlen($valor))
            : substr($valor, 0, 3).str_repeat('*', max(strlen($valor) - 6, 3)).substr($valor, -3);
    }

    /**
     * Los dos correos de la cuenta van a rutas del portal, no a las del panel.
     *
     * Las notificaciones de serie construyen sus enlaces con
     * route('verification.verify') y route('password.reset'), que este proyecto
     * no define: las pantallas de cuenta viven bajo /revista y sus rutas se
     * llaman «revista.autor.*». Sin estas dos redefiniciones, los correos
     * reventarían al generarse.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerificarCorreo);
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new RestablecerContrasena($token));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'documento_identidad' => 'encrypted',
            'whatsapp' => 'encrypted',
        ];
    }
}
