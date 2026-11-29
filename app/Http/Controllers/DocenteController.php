<?php

namespace App\Http\Controllers;

use App\Models\Docente;
use App\Services\PublicContentCache;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DocenteController extends Controller
{
    public function index(Request $request, PublicContentCache $content): View
    {
        $categoria = $request->string('categoria')->toString();
        $categoria = array_key_exists($categoria, Docente::CATEGORIAS) ? $categoria : null;

        return view('docentes.index', [
            'docentes' => $content->docentes($request->integer('page', 1), $categoria)->withQueryString(),
            'autoridades' => $content->autoridades(),
            'conteos' => $content->conteoPorCategoria(),
            'categoria' => $categoria,
        ]);
    }

    public function show(Docente $docente): View
    {
        abort_unless(
            $docente->activo && $docente->estado_revision === 'verified',
            404,
        );

        $docente->loadMissing('media');

        return view('docentes.show', compact('docente'));
    }
}
