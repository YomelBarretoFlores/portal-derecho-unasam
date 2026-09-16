<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Una animación de entrada no puede dejar el portal en blanco.
 *
 * El scroll-reveal esconde el contenido y lo va mostrando al entrar en
 * pantalla. Para que no haya parpadeo, esconderlo tiene que ocurrir antes del
 * primer pintado, y eso solo puede hacerlo el script en línea de la cabecera.
 * El precio es que, si app.js no llega a ejecutarse —error de red, bloqueador,
 * un fallo nuestro—, la portada se queda vacía: todo el contenido con
 * «opacity: 0» y nadie que lo revele.
 *
 * El seguro son dos piezas que solo funcionan juntas: el temporizador que
 * desarma, en la cabecera, y la marca que app.js deja para decir «ya estoy».
 * Si alguien quita una de las dos al refactorizar, nada falla en desarrollo
 * —donde app.js siempre carga— y el sitio se rompe solo para quien tenga la
 * mala suerte de que el script no le llegue. Por eso se comprueban aquí.
 */
class AnimacionesNoDejanLaPaginaEnBlancoTest extends TestCase
{
    public function test_the_layout_disarms_the_animation_if_the_script_never_runs(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));

        $this->assertStringContainsString(
            "classList.add('reveal-armado')",
            $layout,
            'La cabecera ya no arma las animaciones antes del primer pintado.',
        );

        $this->assertStringContainsString(
            "classList.remove('reveal-armado')",
            $layout,
            'Falta el temporizador que desarma las animaciones si app.js no arranca.',
        );

        $this->assertStringContainsString(
            'revealListo',
            $layout,
            'El temporizador debe consultar la marca que deja app.js antes de desarmar.',
        );
    }

    public function test_the_script_marks_itself_as_ready(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString(
            "dataset.revealListo = '1'",
            $js,
            'app.js ya no avisa de que arrancó; el temporizador desarmaría las animaciones siempre.',
        );
    }

    /**
     * El contenido se esconde solo bajo «reveal-armado». Una regla suelta sobre
     * «.reveal» lo escondería también sin JavaScript, que es el caso que todo
     * este mecanismo existe para evitar.
     */
    public function test_the_stylesheet_only_hides_content_when_armed(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        preg_match_all('/^\s*(?:html[^\{]*)?\.reveal\b[^\{]*\{[^\}]*\}/m', $css, $reglas);

        foreach ($reglas[0] as $regla) {
            if (! str_contains($regla, 'opacity: 0')) {
                continue;
            }

            $this->assertStringContainsString(
                'reveal-armado',
                $regla,
                "Esta regla esconde el contenido sin exigir que las animaciones estén armadas:\n".$regla,
            );
        }
    }
}
