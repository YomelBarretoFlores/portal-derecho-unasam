<?php

namespace App\Http\Controllers\Revista\Autor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Revista\Autor\Concerns\CuidaElAcceso;
use App\Models\Autor;
use App\Services\RevistaService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as ReglaDeContrasena;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RecuperacionController extends Controller
{
    use CuidaElAcceso;

    /**
     * El broker se nombra SIEMPRE.
     *
     * Password::broker() sin argumento usa el de «users», que es el del panel.
     * Llamarlo así desde aquí emitiría tokens de autor contra la tabla del
     * panel, que es exactamente el cruce que estas dos identidades separadas
     * existen para impedir.
     */
    private const BROKER = 'autores';

    public function crear(RevistaService $revistas): View
    {
        $this->exigeQueEsteAbierto();
        $revista = $revistas->revistaPublica();
        abort_unless($revista, 404);

        return view('revista.autor.recuperar', ['revista' => $revista]);
    }

    public function enviar(Request $request): RedirectResponse
    {
        $this->exigeQueEsteAbierto();

        $datos = $request->validate([
            'website' => ['nullable', 'max:0'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ]);

        $correo = $this->correoNormalizado($datos['email']);
        $clave = $this->claveDeIntentos($request, $correo);
        $this->frenaSiHayDemasiadosIntentos($clave, 3, 'email');
        RateLimiter::hit($clave, 3600);

        // Se ignora el resultado a propósito: «te hemos enviado un correo» se
        // responde igual exista la cuenta o no. Distinguirlo convertiría esta
        // pantalla en un comprobador de direcciones registradas.
        Password::broker(self::BROKER)->sendResetLink(['email' => $correo]);

        return to_route('revista.autor.recuperar')->with('recuperacion_enviada', true);
    }

    public function editar(Request $request, string $token, RevistaService $revistas): View
    {
        $this->exigeQueEsteAbierto();
        $revista = $revistas->revistaPublica();
        abort_unless($revista, 404);

        return view('revista.autor.restablecer', [
            'revista' => $revista,
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $this->exigeQueEsteAbierto();

        $datos = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'password' => ['required', 'confirmed', ReglaDeContrasena::min(12)->letters()->numbers()->uncompromised()],
        ], ['password.confirmed' => 'Las dos contraseñas no coinciden.']);

        $datos['email'] = $this->correoNormalizado($datos['email']);

        // También aquí hay límite por cuenta: comprobar la contraseña nueva
        // contra la lista de filtraciones es una llamada de red, y sin tope se
        // puede provocar desde fuera todas las veces que se quiera.
        $clave = $this->claveDeIntentos($request, $datos['email']);
        $this->frenaSiHayDemasiadosIntentos($clave, 10, 'email');
        RateLimiter::hit($clave, 3600);

        $estado = Password::broker(self::BROKER)->reset($datos, function (Autor $autor, string $contrasena): void {
            $autor->forceFill([
                'password' => $contrasena,
                // Rotar el token de recuerdo por higiene. Lo que de verdad echa
                // a quien hubiera entrado con la contraseña vieja es el cambio
                // del hash: «auth.session» lo compara en la siguiente petición
                // de cada sesión abierta y cierra las que no cuadren.
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($autor));
        });

        if ($estado !== Password::PasswordReset) {
            throw ValidationException::withMessages([
                'email' => 'Ese enlace ya no sirve. Pide uno nuevo y vuelve a intentarlo.',
            ]);
        }

        return to_route('revista.autor.acceso')->with('contrasena_restablecida', true);
    }
}
