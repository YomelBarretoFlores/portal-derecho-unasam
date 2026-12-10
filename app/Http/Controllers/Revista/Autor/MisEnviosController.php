<?php

namespace App\Http\Controllers\Revista\Autor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Revista\Autor\Concerns\CuidaElAcceso;
use App\Models\RevistaEnvio;
use App\Services\RevistaService;
use App\Services\RevistaSubmissionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * El expediente del autor: lo que vino a buscar cuando se creó la cuenta.
 *
 * Aquí es donde por fin se responde a lo que pedía el cliente —cuándo envié,
 * por qué fases pasó, si hubo correcciones, quién lo aprobó y cuándo—, leyendo
 * la bitácora que el equipo editorial va escribiendo desde el panel.
 */
class MisEnviosController extends Controller
{
    use CuidaElAcceso;

    public function index(RevistaService $revistas): View
    {
        $this->exigeQueEsteAbierto();
        $revista = $revistas->revistaPublica();
        abort_unless($revista, 404);

        return view('revista.autor.mis-envios', [
            'revista' => $revista,
            'envios' => $this->deLaAutora()->with('lineaInvestigacion')->withCount('versiones')->get(),
        ]);
    }

    public function show(string $codigo, RevistaService $revistas): View
    {
        $this->exigeQueEsteAbierto();
        $revista = $revistas->revistaPublica();
        abort_unless($revista, 404);

        $envio = $this->suyoOCuatrocientosCuatro($codigo);

        return view('revista.autor.envio', [
            'revista' => $revista,
            'envio' => $envio,
            // Solo lo que es para el autor: las notas internas del equipo
            // editorial viven en las mismas filas y no salen de aquí.
            'eventos' => $envio->eventosVisibles()->get(),
            'versiones' => $envio->versiones()->orderBy('numero')->get(),
            'fase' => RevistaEnvio::fasePublica($envio->estado),
            'admiteCorreccion' => in_array($envio->estado, RevistaEnvio::ESTADOS_ADMITEN_CORRECCION, true),
        ]);
    }

    /**
     * Descarga de un archivo propio.
     *
     * Ruta aparte de la del panel a propósito. La del panel llama a
     * Gate::authorize('view', $envio), que entra en ContentPolicy, cuya firma
     * exige un User: pasarle un Autor no da un 403, revienta con un error de
     * tipo. Aquí la única comprobación que hace falta es la de propiedad, y se
     * hace sobre la consulta, no después.
     */
    public function archivo(string $codigo, string $tipo): StreamedResponse
    {
        $this->exigeQueEsteAbierto();
        $envio = $this->suyoOCuatrocientosCuatro($codigo);

        $rutas = [
            'manuscrito' => $envio->manuscrito_path,
            'carta' => $envio->carta_path,
            'declaracion' => $envio->declaracion_path,
            'constancia' => $envio->constancia_estilo_path,
        ];

        abort_unless(isset($rutas[$tipo]), 404);

        return Storage::disk(config('submissions.disk'))->download(
            $rutas[$tipo],
            $envio->codigo_seguimiento.'-'.$tipo.'.'.pathinfo($rutas[$tipo], PATHINFO_EXTENSION),
        );
    }

    /**
     * Descarga de una versión corregida propia.
     *
     * Misma regla que archivo(): la propiedad se comprueba en la consulta y lo
     * ajeno o inexistente responde 404. La versión se busca dentro del envío,
     * nunca por su id global, para que no se pueda pedir la de otro manuscrito.
     */
    public function version(string $codigo, int $numero): StreamedResponse
    {
        $this->exigeQueEsteAbierto();
        $envio = $this->suyoOCuatrocientosCuatro($codigo);
        $version = $envio->versiones()->where('numero', $numero)->firstOrFail();

        return Storage::disk(config('submissions.disk'))->download(
            $version->archivo_path,
            $envio->codigo_seguimiento.'-version-'.$version->numero.'.docx',
        );
    }

    /**
     * Enviar una corrección desde el propio expediente, sin código.
     *
     * El formulario anónimo pide código y correo porque no sabe quién eres.
     * Aquí sí se sabe, así que pedirlos sería pedirle a alguien que se
     * identifique dos veces. Si llegara un «codigo_seguimiento» en la petición
     * se ignora: el manuscrito sale de la sesión y de la URL, nunca de un campo
     * que el navegador pueda cambiar.
     */
    public function correccion(Request $request, string $codigo, RevistaSubmissionService $submissions): RedirectResponse
    {
        $this->exigeQueEsteAbierto();
        abort_unless($submissions->available(), 503, 'La recepción de envíos todavía no está habilitada.');

        $envio = $this->suyoOCuatrocientosCuatro($codigo);

        if (! in_array($envio->estado, RevistaEnvio::ESTADOS_ADMITEN_CORRECCION, true)) {
            throw ValidationException::withMessages([
                'manuscrito_corregido' => 'Este manuscrito no está esperando correcciones ahora mismo.',
            ]);
        }

        $datos = $request->validate([
            'website_correction' => ['nullable', 'max:0'],
            'manuscrito_corregido' => ['required', 'file', 'mimes:docx', 'max:'.config('submissions.manuscript_max_kb')],
            'nota_autor' => ['nullable', 'string', 'max:2000'],
        ]);

        $submissions->addCorrection($envio, $request->file('manuscrito_corregido'), $datos['nota_autor'] ?? null);

        return to_route('revista.autor.envio', $envio->codigo_seguimiento)->with('correccion_enviada', true);
    }

    /** La consulta base: siempre acotada a quien tiene la sesión. */
    private function deLaAutora(): Builder
    {
        return RevistaEnvio::query()->where('autor_id', Auth::guard('autor')->id());
    }

    /**
     * El manuscrito, si es suyo. Si no, 404 —no 403—.
     *
     * El filtro va en la consulta, no en una comprobación posterior: así no
     * existe el momento en el que el envío de otra persona está cargado en
     * memoria esperando a que alguien se acuerde de comprobar de quién es.
     *
     * Y responde 404 en vez de 403 porque un 403 confirma que ese código
     * existe: bastaría con ir probando para saber qué manuscritos hay.
     */
    private function suyoOCuatrocientosCuatro(string $codigo): RevistaEnvio
    {
        return $this->deLaAutora()
            ->where('codigo_seguimiento', strtoupper(trim($codigo)))
            ->firstOrFail();
    }
}
