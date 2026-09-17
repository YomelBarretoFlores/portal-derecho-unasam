<?php

namespace App\Http\Controllers\Revista\Autor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Revista\Autor\Concerns\CuidaElAcceso;
use App\Models\Autor;
use App\Services\RevistaService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class VerificacionController extends Controller
{
    use CuidaElAcceso;

    /**
     * Confirma la dirección desde el enlace del correo.
     *
     * No exige sesión iniciada, y es correcto: la URL va firmada por el
     * servidor y caduca, y el hash comprueba que corresponde al correo de esa
     * cuenta. Exigir además sesión obligaría a entrar antes de poder confirmar
     * —y a mantener una pantalla para el estado «dentro pero sin confirmar»—
     * sin añadir ninguna garantía que la firma no dé ya.
     */
    public function verificar(Request $request, string $id, string $hash): RedirectResponse
    {
        $this->exigeQueEsteAbierto();

        $autor = Autor::query()->find($id);

        // Un solo mensaje para «no existe» y «el hash no cuadra»: el enlace ni
        // confirma ni desmiente que haya una cuenta detrás de ese número.
        if (! $autor || ! hash_equals(sha1($autor->getEmailForVerification()), $hash)) {
            return to_route('revista.autor.acceso')->with('verificacion_fallida', true);
        }

        if ($autor->hasVerifiedEmail()) {
            return to_route('revista.autor.acceso')->with('verificacion_ya_hecha', true);
        }

        $autor->markEmailAsVerified();
        event(new Verified($autor));

        return to_route('revista.autor.acceso')->with('verificacion_hecha', true);
    }

    public function crearReenvio(RevistaService $revistas): View
    {
        $this->exigeQueEsteAbierto();
        $revista = $revistas->revistaPublica();
        abort_unless($revista, 404);

        return view('revista.autor.reenviar-verificacion', ['revista' => $revista]);
    }

    public function reenviar(Request $request): RedirectResponse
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

        $autor = Autor::query()->where('email', $correo)->first();

        if ($autor && ! $autor->hasVerifiedEmail()) {
            $autor->sendEmailVerificationNotification();
        }

        // La respuesta es la misma exista o no la cuenta, y esté o no
        // confirmada: si cambiara, este formulario diría quién tiene cuenta.
        return to_route('revista.autor.reenviar')->with('reenvio_hecho', true);
    }
}
