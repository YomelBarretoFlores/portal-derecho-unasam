<?php

namespace App\Services;

/**
 * Si el portal avisa al autor por correo, y si no, por qué no.
 *
 * Existe para que la página y el servicio que envía no puedan discrepar. La
 * página leía el interruptor a secas y el servicio comprobaba además que el
 * «mailer» fuera real; con los avisos encendidos y MAIL_MAILER en «log», la
 * página prometía «te escribiremos cuando haya novedades» y no salía ni un
 * mensaje. Una sola fuente de verdad y ese desajuste deja de ser posible.
 */
class AvisosAlAutorService
{
    public function avisaAlAutor(): bool
    {
        return $this->motivosPorLosQueNoAvisa() === [];
    }

    /**
     * @return array<int, string>
     */
    public function motivosPorLosQueNoAvisa(): array
    {
        $motivos = [];

        if (! config('submissions.notify_authors')) {
            $motivos[] = 'Los avisos por correo al autor están desactivados (SUBMISSIONS_NOTIFY_AUTHORS).';
        }

        // «log» escribe el correo en un fichero y «array» lo tira: con
        // cualquiera de los dos, el equipo editorial creería que sus autores
        // están enterados cuando no lo están.
        if (in_array((string) config('mail.default'), ['log', 'array'], true)) {
            $motivos[] = sprintf(
                'El servidor no envía correos (MAIL_MAILER está en «%s»).',
                (string) config('mail.default'),
            );
        }

        return $motivos;
    }
}
