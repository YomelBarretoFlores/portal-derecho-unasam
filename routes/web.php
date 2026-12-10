<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\BuscadorController;
use App\Http\Controllers\ComunicadoController;
use App\Http\Controllers\DocenteController;
use App\Http\Controllers\EstadisticaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PreviewController;
use App\Http\Controllers\Revista\Autor\AccesoController;
use App\Http\Controllers\Revista\Autor\MisEnviosController;
use App\Http\Controllers\Revista\Autor\PerfilController;
use App\Http\Controllers\Revista\Autor\RecuperacionController;
use App\Http\Controllers\Revista\Autor\RegistroController;
use App\Http\Controllers\Revista\Autor\VerificacionController;
use App\Http\Controllers\RevistaController;
use App\Http\Controllers\RevistaSubmissionController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/buscar', BuscadorController::class)->name('buscar');

Route::middleware(['auth', 'signed:relative'])->prefix('preview')->name('preview.')->group(function (): void {
    Route::get('/blog/{post}', [PreviewController::class, 'blog'])->name('blog');
    Route::get('/comunicados/{comunicado}', [PreviewController::class, 'comunicado'])->name('comunicado');
    Route::get('/docentes/{docente}', [PreviewController::class, 'docente'])->name('docente');
    Route::get('/revista/{revista}', [PreviewController::class, 'revista'])->name('revista');
    Route::get('/revista-numeros/{numero}', [PreviewController::class, 'numero'])->name('revista-numero');
    Route::get('/articulos/{articulo}', [PreviewController::class, 'articulo'])->name('articulo');
});

// --- Programa ---
Route::get('/presentacion', [PageController::class, 'presentacion'])->name('presentacion');
Route::get('/resumen', [PageController::class, 'resumen'])->name('resumen');
Route::get('/historia', [PageController::class, 'historia'])->name('historia');
Route::get('/mision', [PageController::class, 'mision'])->name('mision');
Route::get('/campo-laboral', [PageController::class, 'campoLaboral'])->name('campo-laboral');
Route::get('/objetivos', [PageController::class, 'objetivos'])->name('objetivos');

// --- Académico ---
Route::get('/plan-2023', [PageController::class, 'planEstudios2023'])->name('plan-2023');
Route::get('/plan-2019', [PageController::class, 'planEstudios2019'])->name('plan-2019');
Route::get('/competencias', [PageController::class, 'competencias'])->name('competencias');
Route::get('/perfil-ingreso', [PageController::class, 'perfilIngreso'])->name('perfil-ingreso');
Route::get('/perfil-egreso', [PageController::class, 'perfilEgreso'])->name('perfil-egreso');

// --- Publicaciones ---
Route::get('/revista', [RevistaController::class, 'index'])->name('revista');
Route::get('/revista/actual', [RevistaController::class, 'actual'])->name('revista.actual');
Route::get('/revista/archivos', [RevistaController::class, 'archivos'])->name('revista.archivos');
Route::get('/revista/politicas-editoriales', [RevistaController::class, 'politicas'])->name('revista.politicas');
// Cada política tiene página propia, colgando del índice. No van al menú: son
// dieciséis y crecerán, y un desplegable con dieciséis entradas no lo lee nadie.
Route::get('/revista/politicas-editoriales/{politica:slug}', [RevistaController::class, 'politica'])->name('revista.politica');
Route::get('/revista/comite-editorial', [RevistaController::class, 'comiteEditorial'])->name('revista.comite-editorial');
Route::get('/revista/comite-cientifico', [RevistaController::class, 'comiteCientifico'])->name('revista.comite-cientifico');
Route::get('/revista/avisos', [RevistaController::class, 'avisos'])->name('revista.avisos');
Route::get('/revista/envios', [RevistaController::class, 'envios'])->name('revista.envios');
Route::post('/revista/envios', [RevistaSubmissionController::class, 'store'])->middleware('throttle:5,60')->name('revista.envios.store');
Route::post('/revista/envios/correccion', [RevistaSubmissionController::class, 'correction'])->middleware('throttle:5,60')->name('revista.envios.correction');
Route::post('/revista/envios/codigo-guardado', [RevistaSubmissionController::class, 'forgetCode'])->name('revista.envios.codigo-guardado');
Route::get('/revista/envios/consulta', [RevistaSubmissionController::class, 'status'])->name('revista.envios.consulta');
Route::post('/revista/envios/consulta', [RevistaSubmissionController::class, 'lookup'])->middleware('throttle:10,60')->name('revista.envios.consulta.buscar');
Route::get('/revista/sobre-la-revista', [RevistaController::class, 'sobre'])->name('revista.sobre');
Route::get('/revista/indexacion', [RevistaController::class, 'indexacion'])->name('revista.indexacion');
Route::get('/revista/contacto', [RevistaController::class, 'contacto'])->name('revista.contacto');
Route::get('/revista/declaracion-privacidad', [RevistaController::class, 'privacidad'])->name('revista.privacidad');
Route::get('/revista/preservacion-digital', [RevistaController::class, 'preservacion'])->name('revista.preservacion');
Route::get('/revista/formatos-y-plantillas', [RevistaController::class, 'formatos'])->name('revista.formatos');
Route::get('/revista/normas-para-autores', [RevistaController::class, 'normas'])->name('revista.normas');

/*
 * Cuentas de autor.
 *
 * Van bajo /revista y con nombres «revista.autor.*» por dos motivos concretos:
 * el tema granate del micrositio se activa con routeIs('revista*'), y la barra
 * de la revista deja fuera lo que lleva «.autor.» igual que lo que lleva
 * «.admin.» —son accesos, no secciones—.
 *
 * Y tienen que declararse ANTES que revista/{numero:slug}, que está más abajo:
 * si no, /revista/acceso se interpretaría como el slug de un número.
 *
 * El «throttle» por IP es una red gruesa. La fina —por correo y por IP, que es
 * la que frena el rociado de contraseñas— la ponen los propios controladores.
 */
Route::prefix('revista')->name('revista.autor.')->group(function (): void {
    Route::get('/acceso', [AccesoController::class, 'create'])->name('acceso');
    Route::post('/acceso', [AccesoController::class, 'store'])->middleware('throttle:20,10')->name('acceso.entrar');
    Route::post('/salir', [AccesoController::class, 'destroy'])->name('salir');

    Route::get('/registro', [RegistroController::class, 'create'])->name('registro');
    Route::post('/registro', [RegistroController::class, 'store'])->middleware('throttle:10,60')->name('registro.crear');
    Route::get('/registro/confirmacion', [RegistroController::class, 'hecho'])->name('registro.hecho');

    Route::get('/verificar-correo/{id}/{hash}', [VerificacionController::class, 'verificar'])
        ->middleware('signed')->name('verificar');
    Route::get('/reenviar-verificacion', [VerificacionController::class, 'crearReenvio'])->name('reenviar');
    Route::post('/reenviar-verificacion', [VerificacionController::class, 'reenviar'])->middleware('throttle:10,60')->name('reenviar.enviar');

    Route::get('/recuperar', [RecuperacionController::class, 'crear'])->name('recuperar');
    Route::post('/recuperar', [RecuperacionController::class, 'enviar'])->middleware('throttle:10,60')->name('recuperar.enviar');
    Route::get('/restablecer/{token}', [RecuperacionController::class, 'editar'])->name('restablecer');
    Route::post('/restablecer', [RecuperacionController::class, 'guardar'])->middleware('throttle:10,60')->name('restablecer.guardar');

    /*
     * Con sesión de autor. El orden importa: «auth:autor» llama a
     * shouldUse('autor'), y solo a partir de ahí «verified» —que pregunta por
     * el usuario del guard por defecto— mira al autor y no al panel.
     *
     * «auth.session» va DESPUÉS de «auth:autor» por el mismo motivo: guarda el
     * hash de la contraseña en la sesión y lo compara en cada petición, bajo
     * una clave que depende del guard por defecto. Es lo que hace que cambiar o
     * restablecer la contraseña eche a las demás sesiones —sin él, la víctima
     * de un robo de sesión restablece su contraseña y el intruso sigue dentro—.
     *
     * A «verified» se le nombra la ruta de destino: sin argumento busca una
     * llamada «verification.notice», que este proyecto no define, y un autor sin
     * confirmar se llevaría una excepción de ruta inexistente en vez de una
     * pantalla que le explique qué hacer.
     */
    Route::middleware(['auth:autor', 'auth.session', 'verified:revista.autor.reenviar'])->group(function (): void {
        Route::get('/mi-perfil', [PerfilController::class, 'edit'])->name('perfil');
        Route::post('/mi-perfil', [PerfilController::class, 'update'])->name('perfil.guardar');
        Route::post('/mi-perfil/contrasena', [PerfilController::class, 'contrasena'])->name('perfil.contrasena');

        Route::get('/mis-envios', [MisEnviosController::class, 'index'])->name('mis-envios');
        Route::get('/mis-envios/{codigo}', [MisEnviosController::class, 'show'])->name('envio');
        Route::get('/mis-envios/{codigo}/archivo/{tipo}', [MisEnviosController::class, 'archivo'])->name('envio.archivo');
        Route::get('/mis-envios/{codigo}/version/{numero}', [MisEnviosController::class, 'version'])
            ->whereNumber('numero')->name('envio.version');
        Route::post('/mis-envios/{codigo}/correccion', [MisEnviosController::class, 'correccion'])
            ->middleware('throttle:5,60')->name('envio.correccion');
    });
});

Route::middleware('auth')->prefix('admin/revista-envios')->name('revista.envios.admin.')->group(function (): void {
    Route::get('/{envio}/archivos/{type}', [RevistaSubmissionController::class, 'download'])->name('download');
    Route::get('/{envio}/versiones/{version}', [RevistaSubmissionController::class, 'downloadVersion'])->name('version');
});
Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/revista/{numero:slug}', [RevistaController::class, 'numero'])->name('revista.numero');
Route::get('/revista/{numero:slug}/{articulo:slug}', [RevistaController::class, 'articulo'])->name('revista.articulo');

// --- Más ---
Route::get('/docentes', [DocenteController::class, 'index'])->name('docentes');
Route::get('/docentes/{docente:slug}', [DocenteController::class, 'show'])->name('docentes.show');
Route::get('/comunicados', [ComunicadoController::class, 'index'])->name('comunicados');
Route::get('/comunicados/{comunicado:slug}', [ComunicadoController::class, 'show'])->name('comunicados.show');
Route::get('/estadisticas/{tipo}', [EstadisticaController::class, 'show'])
    ->where('tipo', 'matriculados|egresados|graduados|titulados')
    ->name('estadisticas');
Route::get('/organigrama', [PageController::class, 'organigrama'])->name('organigrama');
Route::get('/documentos', [PageController::class, 'documentos'])->name('documentos');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
