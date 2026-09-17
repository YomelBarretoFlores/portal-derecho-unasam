<?php

namespace App\Http\Controllers\Revista\Autor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Revista\Autor\Concerns\CuidaElAcceso;
use App\Models\Autor;
use App\Services\RevistaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccesoController extends Controller
{
    use CuidaElAcceso;

    private const MAXIMO_INTENTOS = 5;

    private const BLOQUEO_SEGUNDOS = 900;

    public function create(RevistaService $revistas): View
    {
        $this->exigeQueEsteAbierto();
        $revista = $revistas->revistaPublica();
        abort_unless($revista, 404);

        return view('revista.autor.acceso', ['revista' => $revista]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->exigeQueEsteAbierto();

        $datos = $request->validate([
            'website' => ['nullable', 'max:0'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $correo = $this->correoNormalizado($datos['email']);
        $clave = $this->claveDeIntentos($request, $correo);
        $this->frenaSiHayDemasiadosIntentos($clave, self::MAXIMO_INTENTOS, 'email');

        /*
         * Sin «recordarme» en esta primera entrega.
         *
         * La cookie de recuerdo es una segunda credencial, de vida larga, que
         * vive fuera de la sesión: sobrevive a cerrarla y complica que cambiar
         * la contraseña eche a todo el mundo. Mientras no haga falta, no se
         * añade. El grupo de rutas ya lleva «auth.session», así que el día que
         * se valore, la protección de sesión ya estará puesta.
         */
        if (! Auth::guard('autor')->attempt(['email' => $correo, 'password' => $datos['password']])) {
            RateLimiter::hit($clave, self::BLOQUEO_SEGUNDOS);

            // Si no existe la cuenta, Laravel no ha comprobado ninguna
            // contraseña y habría respondido mucho antes. Se gasta aquí ese
            // tiempo: si no, el mensaje único daría igual, porque el reloj
            // seguiría diciendo quién tiene cuenta y quién no.
            if (! Autor::query()->where('email', $correo)->exists()) {
                $this->igualaElTiempoDeRespuesta();
            }

            /*
             * Un solo mensaje para «no existe» y «contraseña incorrecta».
             *
             * Distinguirlos convierte el formulario en un comprobador de
             * direcciones: cualquiera puede averiguar qué docentes tienen
             * cuenta probando correos. Con un mensaje único no se puede.
             */
            throw ValidationException::withMessages([
                'email' => 'Esos datos no coinciden con ninguna cuenta.',
            ]);
        }

        RateLimiter::clear($clave);

        // Contra la fijación de sesión: el identificador con el que el visitante
        // llegó deja de ser válido en el momento en que pasa a estar dentro.
        $request->session()->regenerate();

        return redirect()->intended(route('revista.envios'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('autor')->logout();

        /*
         * migrate(true), no regenerate() y no invalidate().
         *
         * Los tres se parecen y hacen cosas muy distintas:
         *
         * - invalidate() vacía la sesión entera, y la sesión es una sola para
         *   todo el navegador: un docente que sea a la vez editor y autor
         *   quedaría también fuera del panel por cerrar su sesión de autor.
         * - regenerate() —que es lo que había aquí— cambia el identificador
         *   pero NO borra el registro anterior: su parámetro «destroy» vale
         *   false por defecto. La fila vieja seguía en el almacén con la sesión
         *   iniciada, así que quien hubiera copiado la cookie antes de pulsar
         *   «Cerrar sesión» seguía dentro hasta que caducara. En un ordenador
         *   compartido —una sala de cómputo— eso es el caso normal, no el raro.
         * - migrate(true) destruye el registro anterior y no vacía los datos:
         *   se va la sesión de autor y se queda la del panel, que es justo lo
         *   que se quería.
         */
        $request->session()->migrate(true);
        $request->session()->regenerateToken();

        return to_route('revista')->with('sesion_cerrada', true);
    }
}
