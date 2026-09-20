<?php

namespace App\Http\Controllers\Revista\Autor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Revista\Autor\Concerns\CuidaElAcceso;
use App\Models\Autor;
use App\Services\RevistaService;
use App\Support\Paises;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PerfilController extends Controller
{
    use CuidaElAcceso;

    public function edit(RevistaService $revistas): View
    {
        $this->exigeQueEsteAbierto();
        $revista = $revistas->revistaPublica();
        abort_unless($revista, 404);

        return view('revista.autor.perfil', [
            'revista' => $revista,
            'autor' => Auth::guard('autor')->user(),
        ]);
    }

    /**
     * Actualiza los datos declarados.
     *
     * Cambiarlos aquí NO reescribe los envíos ya presentados: cada manuscrito
     * guarda copia de lo que se declaró el día que se envió. Es a propósito —si
     * se leyeran por la relación, corregir hoy una afiliación cambiaría lo que
     * dice un envío de hace un año, y la evidencia dejaría de serlo.
     */
    public function update(Request $request): RedirectResponse
    {
        $this->exigeQueEsteAbierto();
        $autor = Auth::guard('autor')->user();

        $datos = $request->validate([
            'nombres' => ['required', 'string', 'max:120'],
            'apellidos' => ['required', 'string', 'max:120'],
            'documento_identidad' => ['required', 'string', 'min:6', 'max:20'],
            'afiliacion' => ['required', 'string', 'max:255'],
            'ciudad' => ['required', 'string', 'max:120'],
            'pais' => ['required', 'string', Paises::regla($autor->pais)],
            'whatsapp' => ['required', 'regex:/^\+[1-9][0-9]{7,14}$/'],
            'orcid' => ['nullable', 'regex:/^(https:\/\/orcid\.org\/)?\d{4}-\d{4}-\d{4}-[\dX]{4}$/i'],
        ], ['whatsapp.regex' => 'Incluye el código de país, por ejemplo +51950061184.']);

        // Con tope, aunque haga falta sesión: un formulario autenticado sin
        // límite sigue siendo un formulario que se puede pulsar en bucle.
        $clave = $this->claveDeIntentos($request, (string) $autor->email).'|perfil';
        $this->frenaSiHayDemasiadosIntentos($clave, 20, 'nombres');
        RateLimiter::hit($clave, 3600);

        $autor->update($datos);

        return to_route('revista.autor.perfil')->with('perfil_guardado', true);
    }

    /**
     * Cambia la contraseña.
     *
     * Pide la actual en el propio formulario en vez de apoyarse en el
     * middleware «password.confirm». Ese middleware guarda su marca en una
     * única clave de sesión, y la sesión es la misma para el panel y para el
     * portal: un editor que hubiera confirmado su contraseña en /admin
     * satisfaría la comprobación aquí sin escribir nada. Preguntarla en el
     * formulario no tiene ese agujero.
     */
    public function contrasena(Request $request): RedirectResponse
    {
        $this->exigeQueEsteAbierto();
        $autor = Auth::guard('autor')->user();

        $datos = $request->validateWithBag('contrasena', [
            'password_actual' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()->uncompromised()],
        ], ['password.confirmed' => 'Las dos contraseñas nuevas no coinciden.']);

        /*
         * Límite estricto, y no por capricho: cada intento hace un Hash::check
         * —caro a propósito— y además una llamada de red para comprobar que la
         * contraseña nueva no esté en filtraciones conocidas. Sin tope, una
         * sesión legítima basta para tener al servidor ocupado.
         */
        $clave = $this->claveDeIntentos($request, (string) $autor->email).'|contrasena';
        $this->frenaSiHayDemasiadosIntentos($clave, 5, 'password_actual');
        RateLimiter::hit($clave, 3600);

        if (! Hash::check($datos['password_actual'], $autor->password)) {
            throw ValidationException::withMessages([
                'password_actual' => 'La contraseña actual no es correcta.',
            ])->errorBag('contrasena');
        }

        $autor->update(['password' => $datos['password']]);

        /*
         * Cambiar la contraseña cierra la sesión en todas partes, incluida esta.
         *
         * Es lo que uno espera cuando la cambia porque sospecha que alguien
         * entró: que ese alguien salga. Las demás sesiones las echa el
         * middleware «auth.session», que compara el hash guardado con el actual
         * en la siguiente petición de cada una. Esta se cierra aquí mismo, con
         * migrate(true) para que el registro anterior no quede vivo.
         *
         * El precio es tener que volver a entrar. Es el precio correcto: la
         * alternativa —mantener viva esta sesión— obliga a manipular a mano la
         * clave interna del middleware, y si se hace mal el autor se expulsa a
         * sí mismo sin entender por qué.
         */
        Auth::guard('autor')->logout();
        $request->session()->migrate(true);
        $request->session()->regenerateToken();

        return to_route('revista.autor.acceso')->with('contrasena_cambiada', true);
    }

    /** @return array<int, string> Los campos que el autor declara, para la vista. */
    public static function camposDeclarados(): array
    {
        return Autor::CAMPOS_DECLARADOS;
    }
}
