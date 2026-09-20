<?php

namespace App\Http\Controllers;

use App\Models\Articulo;
use App\Models\Revista;
use App\Models\RevistaAviso;
use App\Models\RevistaDocumento;
use App\Models\RevistaNumero;
use App\Models\RevistaPolitica;
use App\Services\AvisosAlAutorService;
use App\Services\CuentasDeAutorService;
use App\Services\DatosDeclaradosDelAutor;
use App\Services\PublicContentCache;
use App\Services\RevistaService;
use App\Services\RevistaSubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RevistaController extends Controller
{
    public function index(Request $request, PublicContentCache $content): View
    {
        $q = trim($request->string('q')->toString());

        return view('revista.index', [
            ...$content->revista($q, $request->integer('page', 1)),
            'q' => $q,
        ]);
    }

    public function numero(Request $request, RevistaNumero $numero, RevistaService $revista): View
    {
        abort_unless(RevistaNumero::query()->publicados()->whereKey($numero->getKey())->exists(), 404);
        $numero->load(['revista', 'media']);
        $categoria = trim($request->string('categoria')->toString());
        $q = trim($request->string('q')->toString());

        return view('revista.numero', [
            'numero' => $numero,
            'articulos' => $revista->articulos($numero, $q, $categoria),
            'categorias' => Articulo::query()->publicados()->where('revista_numero_id', $numero->id)
                ->distinct()->orderBy('categoria')->pluck('categoria'),
            'categoria' => $categoria,
            'q' => $q,
        ]);
    }

    public function actual(RevistaService $revista): View
    {
        $ficha = $this->ficha($revista);
        $numero = RevistaNumero::query()->publicados()->where('revista_id', $ficha->id)->where('es_actual', true)->with(['media', 'articulos'])->first();

        // La columna de la derecha de «Actual»: presentación, formatos y
        // convocatoria. Todo sale del panel —la presentación de la ficha de la
        // revista, los formatos del recurso Documentos y la convocatoria del
        // recurso Avisos—, así que se administra desde donde ya se administraba
        // y no hay un solo texto escrito en la plantilla.
        return view('revista.actual', [
            'revista' => $ficha,
            'numero' => $numero,
            'formatos' => RevistaDocumento::query()->publicos()
                ->where('revista_id', $ficha->id)->where('categoria', 'formato')
                ->orderBy('orden')->take(3)->get(),
            'convocatoria' => RevistaAviso::query()->publicados()
                ->where('revista_id', $ficha->id)
                ->latest('fecha_publicacion')->first(),
        ]);
    }

    public function archivos(Request $request, RevistaService $revista): View
    {
        $ficha = $this->ficha($revista);
        $numeros = RevistaNumero::query()->publicados()->where('revista_id', $ficha->id)->where('es_actual', false)->with('media')
            ->orderByDesc('fecha_publicacion')->orderByDesc('orden')->paginate(12)->withQueryString();

        return view('revista.archivos', compact('ficha', 'numeros'));
    }

    /**
     * Índice de políticas editoriales.
     *
     * Era una página de texto de 219 caracteres. Pasa a ser el directorio de
     * todas las políticas, agrupadas, con su resumen: es el patrón de Llalliq y
     * de cualquier revista en OJS, y existe porque dieciséis políticas no caben
     * en un menú.
     */
    public function politicas(RevistaService $revista): View
    {
        $ficha = $this->ficha($revista);

        return view('revista.politicas', [
            'revista' => $ficha,
            'intro' => $ficha->contenido_politicas,
            'grupos' => RevistaPolitica::query()->publicadas()
                ->where('revista_id', $ficha->id)
                ->orderBy('orden')->orderBy('titulo')->get()
                ->groupBy('grupo')
                // Se recorren los grupos en el orden declarado en el modelo, no
                // en el que devuelva la base: el lector espera el proceso antes
                // que la ética, y la ética antes que la letra pequeña.
                ->sortBy(fn ($_, string $grupo): int => array_search($grupo, array_keys(RevistaPolitica::GRUPOS), true)),
        ]);
    }

    public function politica(RevistaPolitica $politica, RevistaService $revista): View
    {
        abort_unless($politica->estado_editorial === 'published', 404);

        return view('revista.politica', [
            'revista' => $this->ficha($revista),
            'politica' => $politica,
            'hermanas' => RevistaPolitica::query()->publicadas()
                ->where('revista_id', $politica->revista_id)
                ->where('grupo', $politica->grupo)
                ->whereKeyNot($politica->getKey())
                ->orderBy('orden')->orderBy('titulo')->get(),
        ]);
    }

    public function sobre(RevistaService $revista): View
    {
        return $this->contentPage($revista, 'Sobre la revista', 'contenido_sobre');
    }

    public function indexacion(RevistaService $revista): View
    {
        return $this->contentPage($revista, 'Indexación', 'contenido_indexacion', 'Derecho y Cultura es una revista científica digital de periodicidad semestral de la Universidad Nacional Santiago Antúnez de Mayolo.');
    }

    /**
     * Texto de respaldo de la declaración de privacidad.
     *
     * El anterior decía «no se recopilan datos personales mediante formularios
     * públicos», y era falso desde antes de las cuentas: el formulario de envío
     * pide documento de identidad, teléfono y afiliación. Con cuentas es
     * indefendible, porque el registro enlaza a esta misma página como base
     * legal del consentimiento que pide marcar.
     *
     * Este texto describe lo que el portal hace de verdad, pero NO es una
     * declaración jurídica: la redacta y firma la Facultad. Por eso lo dice en
     * voz alta, para que nadie lo dé por bueno sin revisarlo. Es además un
     * respaldo: en cuanto el campo del panel tenga contenido, manda ese.
     */
    private const PRIVACIDAD_POR_DEFECTO = 'Derecho y Cultura protege la información de autores y colaboradores durante la gestión editorial. Los datos que se piden en el formulario de envío y, en su caso, al crear una cuenta de autor —nombre, documento de identidad, correo institucional, teléfono y afiliación— se tratan únicamente para gestionar el proceso editorial del manuscrito y no se ceden a terceros. Esta declaración debe ser revisada y aprobada por la Facultad antes de abrir el registro de autores.';

    public function privacidad(RevistaService $revista): View
    {
        return $this->contentPage($revista, 'Declaración de privacidad', 'contenido_privacidad', self::PRIVACIDAD_POR_DEFECTO);
    }

    public function preservacion(RevistaService $revista): View
    {
        return $this->contentPage($revista, 'Preservación digital', 'contenido_preservacion', 'Los números publicados de Derecho y Cultura se conservan en formato PDF y permanecen disponibles para consulta y descarga en el archivo editorial del portal.');
    }

    public function comiteEditorial(RevistaService $revista): View
    {
        $ficha = $this->ficha($revista);
        $groups = ['director_fundador', 'editores', 'comite_editorial', 'correctores_estilo', 'asistentes_editoriales'];

        return view('revista.comite', ['revista' => $ficha, 'title' => 'Comité editorial', 'grupos' => $ficha->miembros->whereIn('grupo', $groups)->groupBy('grupo')]);
    }

    public function comiteCientifico(RevistaService $revista): View
    {
        $ficha = $this->ficha($revista);

        return view('revista.comite', ['revista' => $ficha, 'title' => 'Comité científico', 'grupos' => $ficha->miembros->whereIn('grupo', ['consejo_cientifico', 'consejo_revisores'])->groupBy('grupo')]);
    }

    public function avisos(RevistaService $revista): View
    {
        $ficha = $this->ficha($revista);
        $avisos = RevistaAviso::query()->publicados()->where('revista_id', $ficha->id)->with('media')->latest('fecha_publicacion')->paginate(10);

        return view('revista.avisos', compact('ficha', 'avisos'));
    }

    public function formatos(RevistaService $revista): View
    {
        $ficha = $this->ficha($revista);
        $documentos = RevistaDocumento::query()->publicos()->where('revista_id', $ficha->id)->where('categoria', 'formato')->orderBy('orden')->get();

        return view('revista.formatos', compact('ficha', 'documentos'));
    }

    public function contacto(RevistaService $revista): View
    {
        $ficha = $this->ficha($revista);

        return view('revista.contacto', ['revista' => $ficha, 'contactos' => $ficha->contactos()->publicos()->get()]);
    }

    public function envios(RevistaService $revista, RevistaSubmissionService $submissions, CuentasDeAutorService $cuentas, AvisosAlAutorService $avisos, DatosDeclaradosDelAutor $declarados): View|RedirectResponse
    {
        $ficha = $this->ficha($revista);

        /*
         * La página sigue siendo pública aunque haga falta cuenta para enviar.
         *
         * Cerrar el GET detrás de la sesión dejaría a cualquiera que quiera
         * saber cómo se publica en esta revista —y a los evaluadores de
         * indexación, que miran justo esto— con una pantalla de acceso. Lo que
         * cambia con la sesión es el formulario, no el acceso a la página.
         */
        /*
         * «$autor» solo cuenta si las cuentas están disponibles, igual que en
         * el POST.
         *
         * Antes esta línea no lo condicionaba y el POST sí, y esa asimetría
         * dejaba un callejón sin salida: si se apagaban las cuentas —o el
         * correo pasaba a «log», que también las cierra— con una sesión abierta,
         * la página dibujaba la variante con sesión (sin los campos del autor)
         * y el servidor seguía exigiéndolos. Siete errores imposibles de
         * corregir, en cada intento, sin ninguna pista de qué hacer.
         */
        $conCuentas = $cuentas->available();
        $autor = $conCuentas ? auth('autor')->user() : null;

        /*
         * Si a la cuenta le falta algo, se le manda al perfil ANTES de empezar.
         *
         * La misma comprobación está en el POST, pero allí llega tarde: para
         * entonces ya ha subido el manuscrito, la carta, la declaración y la
         * constancia, y la redirección se los lleva por delante —un navegador
         * no deja volver a rellenar un campo de archivo—. Descubrirlo al
         * entrar cuesta un clic; descubrirlo al enviar cuesta cuatro subidas.
         *
         * Pasa sobre todo con las cuentas anteriores a separar nombre y
         * apellidos, que pueden no tener apellidos si su nombre era de una
         * sola palabra.
         */
        if ($autor !== null && ($falta = $declarados->loQueFalta($autor)) !== null) {
            return to_route('revista.autor.perfil')
                ->withErrors($falta)
                ->with('perfil_incompleto', true);
        }

        return view('revista.envios', [
            'revista' => $ficha,
            'lineas' => $ficha->lineasInvestigacion()->activas()->get(),
            'submissionsEnabled' => $submissions->available(),
            'conCuentas' => $conCuentas,
            'autor' => $autor,
            'avisaPorCorreo' => $avisos->avisaAlAutor(),
        ]);
    }

    public function normas(RevistaService $revista): View
    {
        $ficha = $revista->revistaPublica();
        abort_unless($ficha && filled($ficha->normas_publicacion), 404);

        $documento = $ficha->documentos()->publicos()->where('categoria', 'norma')->orderBy('orden')->first();

        return view('revista.normas', ['revista' => $ficha, 'documento' => $documento]);
    }

    public function articulo(RevistaNumero $numero, Articulo $articulo): View
    {
        abort_unless(
            RevistaNumero::query()->publicados()->whereKey($numero->getKey())->exists()
            && Articulo::query()->publicados()->where('revista_numero_id', $numero->id)->whereKey($articulo->getKey())->exists(),
            404,
        );
        $articulo->load(['numero.revista', 'media']);

        return view('revista.articulo', compact('numero', 'articulo'));
    }

    private function ficha(RevistaService $service): Revista
    {
        $ficha = $service->revistaPublica();
        abort_unless($ficha, 404);

        return $ficha;
    }

    private function contentPage(RevistaService $service, string $title, string $field, ?string $fallback = null): View
    {
        $revista = $this->ficha($service);
        $content = $revista->{$field} ?: '<p>'.e($fallback ?: 'Información editorial de Derecho y Cultura.').'</p>';

        return view('revista.page', compact('revista', 'title', 'content'));
    }
}
