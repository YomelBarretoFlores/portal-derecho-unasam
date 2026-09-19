<?php

namespace App\Http\Controllers\Revista\Autor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Revista\Autor\Concerns\CuidaElAcceso;
use App\Models\Autor;
use App\Notifications\Autor\YaTienesCuenta;
use App\Services\RevistaService;
use App\Support\Paises;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegistroController extends Controller
{
    use CuidaElAcceso;

    private const MAXIMO_INTENTOS = 5;

    private const BLOQUEO_SEGUNDOS = 3600;

    public function create(RevistaService $revistas): View
    {
        $this->exigeQueEsteAbierto();
        $revista = $revistas->revistaPublica();
        abort_unless($revista, 404);

        return view('revista.autor.registro', ['revista' => $revista]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->exigeQueEsteAbierto();

        $datos = $request->validate([
            'website' => ['nullable', 'max:0'],
            'nombres' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'email' => $this->reglasDelCorreo(),
            'password' => ['required', 'confirmed', $this->reglasDeLaContrasena()],
            'documento_identidad' => ['required', 'string', 'min:6', 'max:20'],
            'afiliacion' => ['required', 'string', 'max:255'],
            'ciudad' => ['required', 'string', 'max:120'],
            'pais' => ['required', 'string', Paises::regla()],
            'whatsapp' => ['required', 'regex:/^\+[1-9][0-9]{7,14}$/'],
            'orcid' => ['nullable', 'regex:/^(https:\/\/orcid\.org\/)?\d{4}-\d{4}-\d{4}-[\dX]{4}$/i'],
            'consentimiento' => ['accepted'],
        ], [
            'whatsapp.regex' => 'Incluye el código de país, por ejemplo +51950061184.',
            'password.confirmed' => 'Las dos contraseñas no coinciden.',
        ]);

        $datos['email'] = $this->correoNormalizado($datos['email']);
        $clave = $this->claveDeIntentos($request, $datos['email']);
        $this->frenaSiHayDemasiadosIntentos($clave, self::MAXIMO_INTENTOS, 'email');
        RateLimiter::hit($clave, self::BLOQUEO_SEGUNDOS);

        $existente = Autor::query()->where('email', $datos['email'])->first();

        if ($existente) {
            // Ni un error ni una pista: el dueño de la dirección recibe un aviso
            // y el formulario responde exactamente lo mismo que si fuera nueva.
            $existente->notify(new YaTienesCuenta);

            return to_route('revista.autor.registro.hecho');
        }

        unset($datos['website'], $datos['consentimiento']);

        $autor = Autor::query()->create($datos);

        // Dispara la notificación de verificación (Laravel la engancha a este
        // evento para cualquier modelo que implemente MustVerifyEmail).
        event(new Registered($autor));

        /*
         * No se inicia sesión aquí, a propósito.
         *
         * Entrar sin haber confirmado el correo deja al autor en un limbo —
         * dentro, pero sin poder enviar— y obliga a mantener una pantalla solo
         * para ese estado. Confirmando primero, el circuito es recto: me
         * registro, confirmo, entro. Y de paso el registro puede responder lo
         * mismo cuando el correo ya existía, que es lo que impide averiguar
         * quién tiene cuenta.
         */
        return to_route('revista.autor.registro.hecho');
    }

    /** Pantalla neutra: dice lo mismo tanto si la cuenta es nueva como si ya existía. */
    public function hecho(RevistaService $revistas): View
    {
        $this->exigeQueEsteAbierto();
        $revista = $revistas->revistaPublica();
        abort_unless($revista, 404);

        return view('revista.autor.registro-hecho', ['revista' => $revista]);
    }

    /**
     * Doce caracteres, con letras y números, y que no aparezca en filtraciones.
     *
     * Lo último lo comprueba Laravel contra Have I Been Pwned enviando solo los
     * cinco primeros caracteres del hash —nunca la contraseña—. Detiene más
     * ataques reales que cualquier regla de «una mayúscula y un símbolo».
     *
     * Si el servidor no tiene salida a internet la comprobación falla sola y
     * deja pasar la contraseña: es un refuerzo, y un refuerzo caído no puede
     * convertirse en un registro que no funciona.
     */
    private function reglasDeLaContrasena(): Password
    {
        return Password::min(12)->letters()->numbers()->uncompromised();
    }
}
