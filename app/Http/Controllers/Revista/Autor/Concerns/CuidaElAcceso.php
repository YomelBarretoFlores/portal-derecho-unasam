<?php

namespace App\Http\Controllers\Revista\Autor\Concerns;

use App\Models\Autor;
use App\Services\CuentasDeAutorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Lo que comparten todas las pantallas de cuenta: la puerta y el cerrojo.
 */
trait CuidaElAcceso
{
    /** Cierra la pantalla entera si las cuentas no están disponibles. */
    protected function exigeQueEsteAbierto(): void
    {
        abort_unless(app(CuentasDeAutorService::class)->available(), 503, 'Las cuentas de autor todavía no están habilitadas.');
    }

    /**
     * El correo, tal como se guarda: en minúsculas y sin espacios.
     *
     * Toda búsqueda por correo pasa por aquí. PostgreSQL distingue mayúsculas,
     * así que consultar con el texto tal cual lo tecleó el visitante no
     * encontraría una cuenta guardada en minúsculas.
     */
    protected function correoNormalizado(string $correo): string
    {
        return Autor::normalizaCorreo($correo);
    }

    /**
     * Iguala el tiempo de respuesta cuando el correo no existe.
     *
     * Aunque el mensaje de error sea el mismo, el reloj delata: con un correo
     * desconocido, Laravel ni siquiera llega a comprobar la contraseña —no hay
     * hash contra el que compararla— y responde bastante antes. Cronometrando
     * unas cuantas peticiones se averigua igual quién tiene cuenta, que es
     * justo lo que el mensaje único venía a impedir.
     *
     * Comprobar contra un hash fijo gasta el mismo tiempo que habría gastado la
     * comprobación real.
     */
    protected function igualaElTiempoDeRespuesta(): void
    {
        // Hash de una contraseña que nadie usa, con el coste configurado.
        Hash::check('contrasena-que-no-existe', '$2y$12$C6UzMDM.H6dfI/f/IKcEeO.bQDlB0.j6i0DDDDDDDDDDDDDDDDDDD');
    }

    /**
     * La clave del límite de intentos: correo **y** IP, no solo IP.
     *
     * Limitar solo por IP deja pasar el rociado de contraseñas —probar una
     * contraseña común contra muchas cuentas desde muchas direcciones— y además
     * castiga a toda una facultad que sale por la misma IP cuando uno se
     * equivoca. Contando las dos cosas, el atacante tiene que superar el límite
     * de cada cuenta por separado.
     */
    protected function claveDeIntentos(Request $request, string $email): string
    {
        return 'autor|'.Str::transliterate(Str::lower($email)).'|'.$request->ip();
    }

    /**
     * Frena si se pasó del límite. Cuenta el intento quien llama, al fallar.
     *
     * @throws ValidationException
     */
    protected function frenaSiHayDemasiadosIntentos(string $clave, int $maximo, string $campo): void
    {
        if (! RateLimiter::tooManyAttempts($clave, $maximo)) {
            return;
        }

        $segundos = RateLimiter::availableIn($clave);

        throw ValidationException::withMessages([
            $campo => $segundos >= 60
                ? 'Demasiados intentos. Inténtalo de nuevo en '.ceil($segundos / 60).' minuto(s).'
                : 'Demasiados intentos. Inténtalo de nuevo en '.$segundos.' segundos.',
        ]);
    }

    /**
     * Reglas del correo: tiene que ser institucional.
     *
     * Se apoya en la misma lista de dominios personales que ya filtra el
     * formulario de envío, para que no puedan contradecirse: sería absurdo
     * aceptar una cuenta con un correo que después el envío va a rechazar.
     *
     * @return array<int, mixed>
     */
    protected function reglasDelCorreo(): array
    {
        return [
            'required', 'string', 'email:rfc', 'max:255',
            function (string $attribute, mixed $value, \Closure $fail): void {
                $dominio = Str::lower(Str::afterLast((string) $value, '@'));

                if (in_array($dominio, config('submissions.personal_email_domains', []), true)) {
                    $fail('Usa tu correo institucional, no una cuenta de correo personal.');
                }
            },
        ];
    }
}
