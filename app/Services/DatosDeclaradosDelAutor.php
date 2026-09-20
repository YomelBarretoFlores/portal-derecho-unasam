<?php

namespace App\Services;

use App\Models\Autor;
use App\Support\Paises;
use Closure;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Lo que declara quien firma un manuscrito, en un solo sitio.
 *
 * Estas reglas se usan en tres momentos distintos y tienen que decir lo mismo
 * en los tres: al validar el formulario anónimo, al revalidar lo que viene de
 * una cuenta antes de copiarlo al expediente, y —esto es lo nuevo— al DIBUJAR
 * el formulario, para avisar antes de que nadie suba nada.
 *
 * Ese tercer uso es el que justifica sacarlas del controlador. Sin él, una
 * cuenta con algún dato que ya no pasa las reglas se descubría al pulsar
 * «Enviar», después de subir el manuscrito, la carta, la declaración y la
 * constancia: los cuatro archivos se perdían en la redirección y había que
 * volver a elegirlos uno por uno. Comprobándolo al entrar, se le manda al
 * perfil con las manos vacías.
 */
class DatosDeclaradosDelAutor
{
    /**
     * @param  array<string, mixed>|null  $yaGuardados  Lo que la cuenta tiene hoy, si se está revalidando
     * @return array<string, array<int, mixed>>
     */
    public function reglas(?array $yaGuardados = null): array
    {
        /*
         * Estricto con lo que se teclea, indulgente con lo que ya está guardado.
         *
         * Es el mismo criterio para los dos campos que este portal endureció
         * después de abrir las cuentas. Los apellidos son obligatorios en todos
         * los formularios —si no, se vuelve al campo único de siempre y no hay
         * manera de citar «Ramírez Cruz, A.»—, pero una cuenta anterior a la
         * separación puede no tenerlos: la migración deja sin apellidos los
         * nombres de una sola palabra en vez de inventárselos. Exigírselos aquí
         * la dejaría sin poder enviar. Con el país pasa igual: la lista cerrada
         * es nueva, y lo que se guardó antes sigue valiendo.
         */
        $revalidando = $yaGuardados !== null;

        return [
            // 120 y no 255 en cada uno: la columna «nombres» tiene 255, y
            // deshacer la migración vuelve a juntarlos ahí con un espacio.
            'nombres' => ['required', 'string', 'max:120'],
            'apellidos' => [$revalidando ? 'nullable' : 'required', 'string', 'max:120'],
            'documento_identidad' => ['required', 'string', 'min:6', 'max:20'],
            'afiliacion' => ['required', 'string', 'max:255'],
            'ciudad' => ['required', 'string', 'max:120'],
            'pais' => ['required', 'string', Paises::regla($yaGuardados['pais'] ?? null)],
            'email_institucional' => ['required', 'email:rfc', 'max:255', function (string $attribute, mixed $value, Closure $fail): void {
                $domain = Str::lower(Str::afterLast((string) $value, '@'));
                if (in_array($domain, config('submissions.personal_email_domains', []), true)) {
                    $fail('Ingresa un correo institucional, no una cuenta de correo personal.');
                }
            }],
            'whatsapp' => ['required', 'regex:/^\+[1-9][0-9]{7,14}$/'],
            'orcid' => ['nullable', 'regex:/^(https:\/\/orcid\.org\/)?\d{4}-\d{4}-\d{4}-[\dX]{4}$/i'],
        ];
    }

    /**
     * Lo que le falta a una cuenta para poder enviar, o null si no le falta nada.
     *
     * Devuelve el validador y no un booleano porque quien pregunta necesita
     * poder enseñarle a la persona QUÉ campo hay que arreglar.
     */
    public function loQueFalta(Autor $autor): ?ValidatorContract
    {
        $declarados = $autor->datosParaEnvio();
        $comprobacion = Validator::make($declarados, $this->reglas($declarados));

        return $comprobacion->fails() ? $comprobacion : null;
    }
}
