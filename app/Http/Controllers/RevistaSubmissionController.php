<?php

namespace App\Http\Controllers;

use App\Models\Revista;
use App\Models\RevistaEnvio;
use App\Models\RevistaEnvioVersion;
use App\Services\CuentasDeAutorService;
use App\Services\RevistaService;
use App\Services\RevistaSubmissionService;
use App\Support\Paises;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RevistaSubmissionController extends Controller
{
    public function store(
        Request $request,
        RevistaService $revistas,
        RevistaSubmissionService $submissions,
        CuentasDeAutorService $cuentas,
    ): RedirectResponse {
        /*
         * Este orden importa y está pinchado por un test.
         *
         * La recepción cerrada se contesta ANTES que la falta de sesión: si se
         * comprobara primero la cuenta, un visitante que llega a un portal con
         * los envíos cerrados acabaría en una pantalla de acceso, se
         * registraría, confirmaría su correo… y solo entonces descubriría que
         * la revista no está recibiendo trabajos.
         */
        abort_unless($submissions->available(), 503, 'La recepción de envíos todavía no está habilitada.');
        $revista = $revistas->revistaPublica();
        abort_unless($revista, 404);

        $conCuentas = $cuentas->available();
        $autor = $conCuentas ? auth('autor')->user() : null;

        if ($conCuentas && $autor === null) {
            return redirect()->guest(route('revista.autor.acceso'));
        }

        if ($autor !== null && config('autores.require_verification') && ! $autor->hasVerifiedEmail()) {
            return to_route('revista.autor.reenviar')->with('falta_confirmar', true);
        }

        /*
         * Con sesión, los datos del autor NO viajan en el formulario.
         *
         * Ni siquiera como campos ocultos o de solo lectura: un campo de solo
         * lectura se sigue pudiendo enviar desde las herramientas del navegador,
         * y entonces el manuscrito quedaría declarado a nombre de otra persona.
         * Se leen de la cuenta, aquí, en el servidor.
         */
        $reglas = $conCuentas
            ? $this->reglasDelManuscrito($revista)
            : [...$this->reglasDelAutor(), ...$this->reglasDelManuscrito($revista)];

        $data = $request->validate($reglas, [
            'whatsapp.regex' => 'Incluye el código de país, por ejemplo +51950061184.',
        ]);

        unset($data['website'], $data['consentimiento'], $data['manuscrito'], $data['carta'], $data['declaracion'], $data['constancia_estilo']);
        $data['coautores'] = array_values(array_filter($data['coautores'] ?? [], fn (?string $value): bool => filled($value))) ?: null;

        if ($autor !== null) {
            $declarados = $autor->datosParaEnvio();

            /*
             * Se revalida lo que viene de la cuenta.
             *
             * La cuenta pudo crearse antes de que se endureciera alguna regla
             * —la lista de dominios personales, por ejemplo—, y estos datos van
             * a quedar copiados en el expediente. Si ya no pasan, el sitio donde
             * se arreglan es el perfil, no este formulario: por eso se le manda
             * allí en vez de enseñarle un error que no podría corregir aquí.
             */
            $comprobacion = Validator::make($declarados, $this->reglasDelAutor($declarados['pais'] ?? null));

            if ($comprobacion->fails()) {
                return to_route('revista.autor.perfil')
                    ->withErrors($comprobacion)
                    ->with('perfil_incompleto', true);
            }

            $data = [...$data, ...$declarados];
        }

        $envio = $submissions->create($revista, $data, [
            'manuscrito' => $request->file('manuscrito'), 'carta' => $request->file('carta'),
            'declaracion' => $request->file('declaracion'), 'constancia_estilo' => $request->file('constancia_estilo'),
        ], $request->ip(), $autor);

        /*
         * El código va a la sesión, no a un mensaje de un solo uso.
         *
         * Antes viajaba en flash, que solo sobrevive a una petición: bastaba
         * con recargar la página —o volver atrás, o un resbalón en el móvil—
         * para perderlo. Con cuentas el código deja de ser imprescindible
         * (el envío está en «Mis envíos»), pero se sigue enseñando porque es la
         * referencia con la que el equipo editorial escribe en sus correos.
         */
        if ($autor === null) {
            session()->put('envio_codigo_reciente', $envio->codigo_seguimiento);
        }

        return $autor !== null
            ? to_route('revista.autor.envio', $envio->codigo_seguimiento)
            : to_route('revista.envios');
    }

    /**
     * Lo que declara quien firma el manuscrito.
     *
     * Vive aparte porque se usa dos veces: para validar el formulario cuando no
     * hay cuentas, y para revalidar lo que viene de la cuenta cuando sí las hay.
     * Tenerlo en un solo sitio impide que las dos puertas acepten cosas
     * distintas.
     *
     * @return array<string, array<int, mixed>>
     */
    private function reglasDelAutor(?string $paisActual = null): array
    {
        return [
            'nombres' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'documento_identidad' => ['required', 'string', 'min:6', 'max:20'],
            'afiliacion' => ['required', 'string', 'max:255'],
            'ciudad' => ['required', 'string', 'max:120'],
            'pais' => ['required', 'string', Paises::regla($paisActual)],
            'email_institucional' => ['required', 'email:rfc', 'max:255', function (string $attribute, mixed $value, \Closure $fail): void {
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
     * El manuscrito en sí: lo que cambia de un envío a otro.
     *
     * @return array<string, array<int, mixed>>
     */
    private function reglasDelManuscrito(Revista $revista): array
    {
        return [
            'website' => ['nullable', 'max:0'],
            'tipo_contribucion' => ['required', Rule::in(array_keys(RevistaEnvio::TIPOS))],
            'revista_linea_investigacion_id' => ['required', Rule::exists('revista_lineas_investigacion', 'id')->where('revista_id', $revista->id)->where('activa', true)],
            'titulo' => ['required', 'string', 'max:255', function (string $attribute, mixed $value, \Closure $fail): void {
                if (str_word_count(strip_tags((string) $value), 0, 'áéíóúÁÉÍÓÚñÑüÜ') > 15) {
                    $fail('El título no debe superar 15 palabras.');
                }
            }],
            'resumen' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                if (str_word_count(strip_tags((string) $value), 0, 'áéíóúÁÉÍÓÚñÑüÜ') > 200) {
                    $fail('El resumen no debe superar 200 palabras.');
                }
            }],
            'coautores' => ['nullable', 'array', 'max:3'],
            'coautores.*' => ['nullable', 'string', 'max:255'],
            'manuscrito' => ['required', 'file', 'mimes:docx', 'max:'.config('submissions.manuscript_max_kb')],
            'carta' => ['required', 'file', 'mimes:docx,pdf', 'max:'.config('submissions.attachment_max_kb')],
            'declaracion' => ['required', 'file', 'mimes:docx,pdf', 'max:'.config('submissions.attachment_max_kb')],
            'constancia_estilo' => ['required', 'file', 'mimes:pdf', 'max:'.config('submissions.attachment_max_kb')],
            'consentimiento' => ['accepted'],
        ];
    }

    /** Retira el código de la sesión cuando el autor confirma que ya lo guardó. */
    public function forgetCode(): RedirectResponse
    {
        session()->forget('envio_codigo_reciente');

        return to_route('revista.envios');
    }

    public function correction(Request $request, RevistaSubmissionService $submissions, CuentasDeAutorService $cuentas): RedirectResponse
    {
        abort_unless($submissions->available(), 503, 'La recepción de envíos todavía no está habilitada.');
        $data = $request->validateWithBag('correccion', [
            'website_correction' => ['nullable', 'max:0'],
            'codigo_seguimiento' => ['required', 'string', 'max:32'],
            'email_institucional_correccion' => ['required', 'email:rfc', 'max:255'],
            'manuscrito_corregido' => ['required', 'file', 'mimes:docx', 'max:'.config('submissions.manuscript_max_kb')],
            'nota_autor' => ['nullable', 'string', 'max:2000'],
        ]);
        $envio = RevistaEnvio::query()->where('codigo_seguimiento', strtoupper($data['codigo_seguimiento']))->first();
        if (! $envio || mb_strtolower($envio->email_institucional) !== mb_strtolower($data['email_institucional_correccion'])) {
            throw ValidationException::withMessages(['codigo_seguimiento' => 'No fue posible validar el código y el correo indicados.'])
                ->errorBag('correccion');
        }

        /*
         * El código sirve para mirar, no para escribir.
         *
         * Con cuentas activas, un manuscrito que tiene dueño solo se corrige
         * desde su expediente, con la sesión iniciada. El formulario anónimo ya
         * estaba oculto, pero la ruta seguía aceptándolo: bastaba con saber el
         * código y el correo —dos datos que viajan en texto plano por correo
         * electrónico y que aparecen en los avisos automáticos— para subir una
         * versión sobre el trabajo de otra persona sin identificarse.
         *
         * La consulta de solo lectura sigue abierta: ahí no se cambia nada, y
         * es lo que cubre al coautor sin cuenta.
         */
        if ($cuentas->available() && $envio->autor_id !== null) {
            throw ValidationException::withMessages([
                'codigo_seguimiento' => 'Este manuscrito está asociado a una cuenta: entra con ella para enviar tu corrección.',
            ])->errorBag('correccion');
        }

        // El autor ya acreditó código y correo, así que se le puede decir con
        // precisión por qué no procede: el envío no está en fase de corrección.
        if (! in_array($envio->estado, RevistaEnvio::ESTADOS_ADMITEN_CORRECCION, true)) {
            throw ValidationException::withMessages([
                'codigo_seguimiento' => 'Este envío no está a la espera de correcciones. Escribe al equipo editorial si necesitas actualizar tu manuscrito.',
            ])->errorBag('correccion');
        }

        $submissions->addCorrection($envio, $request->file('manuscrito_corregido'), $data['nota_autor'] ?? null);

        return to_route('revista.envios')->with('correction_success', true);
    }

    /**
     * Consulta pública de estado. Deliberadamente NO exige que la recepción esté
     * abierta: un autor con un manuscrito en curso debe poder seguirlo aunque se
     * hayan cerrado los envíos nuevos. Es de solo lectura y no toca el disco.
     */
    public function status(RevistaService $revistas, CuentasDeAutorService $cuentas): View
    {
        $ficha = $revistas->revistaPublica();
        abort_unless($ficha, 404);

        return view('revista.consulta', [
            'revista' => $ficha,
            'resultado' => session('consulta_resultado'),
            'conCuentas' => $cuentas->available(),
        ]);
    }

    public function lookup(Request $request, CuentasDeAutorService $cuentas): RedirectResponse
    {
        $data = $request->validateWithBag('consulta', [
            'codigo_seguimiento' => ['required', 'string', 'max:32'],
            'email_consulta' => ['required', 'email:rfc', 'max:255'],
        ]);

        $envio = RevistaEnvio::query()
            ->with('lineaInvestigacion')
            ->withCount('versiones')
            ->where('codigo_seguimiento', strtoupper(trim($data['codigo_seguimiento'])))
            ->first();

        // Mismo mensaje genérico que en correction(): no revela si el código existe.
        if (! $envio || mb_strtolower($envio->email_institucional) !== mb_strtolower($data['email_consulta'])) {
            throw ValidationException::withMessages([
                'codigo_seguimiento' => 'No fue posible validar el código y el correo indicados.',
            ])->errorBag('consulta');
        }

        /*
         * Se seleccionan los campos uno a uno a propósito: nunca se vuelca el
         * modelo, que contiene observaciones internas, documento y rutas de
         * archivo.
         *
         * Y con las cuentas activadas esta ventanilla adelgaza. Deja de ser la
         * puerta principal —el expediente completo, con su historial fechado,
         * vive en «Mis envíos»— y se queda con lo que un código suelto debe
         * poder contestar: en qué fase está y desde cuándo. El título y la
         * línea de investigación dejan de salir aquí porque un código es un
         * dato que se comparte por correo o por WhatsApp, y quien lo tenga en
         * la mano no tiene por qué saber sobre qué escribe su autor.
         *
         * No desaparece: cubre al coautor sin cuenta y a quien pierde el acceso
         * a su correo institucional, que en una universidad pasa.
         */
        $conCuentas = $cuentas->available();

        $resultado = [
            'codigo' => $envio->codigo_seguimiento,
            'estado' => RevistaEnvio::ESTADOS[$envio->estado] ?? $envio->estado,
            'fase' => RevistaEnvio::fasePublica($envio->estado),
            'recibido_en' => $envio->created_at?->toDateTimeString(),
            'con_cuentas' => $conCuentas,
            /*
             * Esto se queda también con cuentas. Es lo único accionable de toda
             * la pantalla: si el manuscrito está esperando una corrección, quien
             * ha acreditado código y correo tiene que enterarse aquí. Antes, con
             * cuentas activas, en su lugar aparecía la invitación a registrarse
             * —y el dato que de verdad le pedía algo se perdía—.
             *
             * No revela nada nuevo: la fase que ya se muestra («Corrección») lo
             * dice igual.
             */
            'admite_correccion' => in_array($envio->estado, RevistaEnvio::ESTADOS_ADMITEN_CORRECCION, true),
        ];

        if (! $conCuentas) {
            $resultado += [
                'titulo' => $envio->titulo,
                'tipo' => RevistaEnvio::TIPOS[$envio->tipo_contribucion] ?? $envio->tipo_contribucion,
                'linea' => $envio->lineaInvestigacion?->nombre,
                'versiones' => $envio->versiones_count,
            ];
        }

        return to_route('revista.envios.consulta')->with('consulta_resultado', $resultado);
    }

    public function download(Request $request, RevistaEnvio $envio, string $type): StreamedResponse
    {
        Gate::authorize('view', $envio);
        $paths = ['manuscrito' => $envio->manuscrito_path, 'carta' => $envio->carta_path, 'declaracion' => $envio->declaracion_path, 'constancia' => $envio->constancia_estilo_path];
        abort_unless(isset($paths[$type]), 404);

        return Storage::disk(config('submissions.disk'))->download($paths[$type], $envio->codigo_seguimiento.'-'.$type.'.'.pathinfo($paths[$type], PATHINFO_EXTENSION));
    }

    public function downloadVersion(Request $request, RevistaEnvio $envio, RevistaEnvioVersion $version): StreamedResponse
    {
        Gate::authorize('view', $envio);
        abort_unless($version->revista_envio_id === $envio->id, 404);

        return Storage::disk(config('submissions.disk'))->download($version->archivo_path, $envio->codigo_seguimiento.'-version-'.$version->numero.'.docx');
    }
}
