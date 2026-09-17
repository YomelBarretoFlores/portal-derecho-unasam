<?php

namespace App\Services;

/**
 * Si las cuentas de autor están abiertas, y si no, por qué no.
 *
 * Mismo criterio que RevistaSubmissionService: el portal no se limita a estar
 * «cerrado», explica qué falta. Aquí importa especialmente porque el motivo
 * más probable no es una decisión editorial sino una carencia del servidor —no
 * hay correo saliente—, y quien administra el portal no tiene por qué deducirlo
 * de una pantalla en blanco.
 */
class CuentasDeAutorService
{
    public function available(): bool
    {
        return $this->unavailableReasons() === [];
    }

    /**
     * @return array<int, string>
     */
    public function unavailableReasons(): array
    {
        $reasons = [];

        if (! config('autores.enabled')) {
            $reasons[] = 'Las cuentas de autor están desactivadas (AUTORES_ENABLED está en false).';
        }

        /*
         * Sin correo saliente, una cuenta es una trampa.
         *
         * El autor se registra, se le pide que confirme su dirección, y el
         * mensaje nunca sale: queda con una cuenta que no puede usar y sin
         * forma de recuperar la contraseña. Es peor que no ofrecer el registro.
         *
         * «log» escribe el correo en un fichero y «array» lo tira: ninguno de
         * los dos lo envía. Se comprueba el mailer configurado, no el envío
         * real, porque comprobar el envío exigiría enviar algo en cada carga.
         */
        if (config('autores.require_verification')
            && in_array((string) config('mail.default'), ['log', 'array'], true)) {
            $reasons[] = sprintf(
                'El servidor no envía correos (MAIL_MAILER está en «%s»): nadie podría confirmar su cuenta ni recuperar su contraseña.',
                (string) config('mail.default'),
            );
        }

        return $reasons;
    }
}
