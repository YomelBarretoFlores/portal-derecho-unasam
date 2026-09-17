<?php

namespace App\Console\Commands;

use App\Models\Revista;
use App\Models\RevistaPolitica;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Deja preparadas, en BORRADOR, las políticas que la revista necesita.
 *
 * No escribe el contenido: una política de ética, de retractaciones o de uso de
 * inteligencia artificial es un compromiso que firma la facultad, no un texto
 * que invente el portal. Lo que hace es dejar la lista montada en el panel —con
 * su título, su grupo y su orden— para que el comité editorial entre, redacte y
 * publique. Mientras estén en borrador no se ven en el sitio.
 *
 * Las marcadas como exigidas son las que Latindex pide de forma explícita para
 * el Catálogo 2.0; sin ellas la revista no entra, por bien que se vea el portal.
 *
 * Es idempotente: se puede ejecutar las veces que haga falta y no toca las que
 * ya existan, ni siquiera su orden.
 */
class PrepararPoliticasRevista extends Command
{
    protected $signature = 'revista:preparar-politicas {--revista= : ID de la revista, si hubiera más de una}';

    protected $description = 'Crea en borrador las políticas editoriales que la revista necesita, sin inventar su contenido';

    /** @var array<int, array{0:string,1:string,2:string,3:bool}> grupo, título, resumen, ¿la exige Latindex? */
    private const POLITICAS = [
        ['proceso', 'Proceso de revisión por pares', 'Cómo se evalúa un manuscrito, en cuántas fases y con qué plazos.', true],
        ['proceso', 'Políticas de sección', 'Qué tipos de trabajo admite cada sección y cuáles se someten a revisión.', false],
        ['proceso', 'Correcciones y retractaciones', 'Qué ocurre cuando se detecta un error o un problema después de publicar.', false],
        ['proceso', 'Frecuencia de publicación', 'Cuántos números al año y en qué meses se publican.', false],

        ['etica', 'Declaración de ética y malas prácticas', 'Compromisos de autores, revisores y equipo editorial.', true],
        ['etica', 'Directrices éticas', 'Normas de conducta en investigación, autoría y conflicto de intereses.', false],
        ['etica', 'Acusaciones de mala conducta', 'Cómo se recibe y se investiga una denuncia sobre un trabajo publicado.', false],
        ['etica', 'Uso de inteligencia artificial', 'Qué se permite, qué se exige declarar y qué no se acepta.', false],
        ['etica', 'Quejas y apelaciones', 'Cómo reclamar una decisión editorial y quién la revisa.', false],

        ['acceso', 'Política de acceso abierto', 'Condiciones de lectura, descarga y reutilización de lo publicado.', true],
        ['acceso', 'Aviso de derechos de autor', 'Qué derechos conserva el autor y bajo qué licencia se publica.', true],
        ['acceso', 'Política de preservación digital', 'Dónde y cómo se conservan los números publicados.', false],
        ['acceso', 'Política de publicidad', 'Si la revista acepta publicidad y bajo qué condiciones.', false],

        ['autores', 'Políticas de citación', 'Cómo se debe citar y qué prácticas de cita no se admiten.', false],
        ['autores', 'Declaración de originalidad', 'Qué declara el autor al enviar y cómo se comprueba.', false],
        ['autores', 'Cargos por publicación', 'Si la revista cobra por enviar o por publicar. Los índices lo preguntan siempre.', false],
    ];

    public function handle(): int
    {
        $revista = $this->option('revista')
            ? Revista::query()->find($this->option('revista'))
            : Revista::query()->first();

        if (! $revista) {
            $this->error('No hay ninguna revista registrada.');

            return self::FAILURE;
        }

        $creadas = 0;
        $existentes = 0;

        foreach (self::POLITICAS as $orden => [$grupo, $titulo, $resumen, $exigida]) {
            $slug = Str::slug($titulo);

            $yaEsta = RevistaPolitica::query()
                ->where('revista_id', $revista->id)->where('slug', $slug)->exists();

            if ($yaEsta) {
                $existentes++;

                continue;
            }

            RevistaPolitica::query()->create([
                'revista_id' => $revista->id,
                'grupo' => $grupo,
                'titulo' => $titulo,
                'slug' => $slug,
                'resumen' => $resumen,
                'contenido' => null,
                'orden' => $orden,
                'estado_editorial' => 'draft',
            ]);
            $creadas++;
        }

        $this->info("Políticas creadas en borrador: {$creadas}. Ya existían: {$existentes}.");
        $this->newLine();
        $this->line('Ninguna se ve en el sitio hasta que alguien escriba su texto y la publique.');
        $this->line('Las que Latindex exige para el Catálogo 2.0:');

        foreach (self::POLITICAS as [$grupo, $titulo, $resumen, $exigida]) {
            if ($exigida) {
                $this->line("  · {$titulo}");
            }
        }

        return self::SUCCESS;
    }
}
