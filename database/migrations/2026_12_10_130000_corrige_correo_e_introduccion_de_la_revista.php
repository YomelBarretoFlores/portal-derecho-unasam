<?php

use App\Models\Revista;
use App\Models\RevistaContacto;
use Illuminate\Database\Migrations\Migration;

/**
 * Two data fixes found in the end-to-end author test (2026-12-10).
 *
 * 1. One journal address. The site showed "revista-dc@unasam.edu.pe" on the
 *    account screens and "revistaDC@unasam.edu.pe" elsewhere. The institutional
 *    directory confirms the mailbox is "revistadc@unasam.edu.pe". The wrong
 *    alternative contact is hidden, not deleted, so the panel keeps the record.
 * 2. The seeded submissions introduction said manuscripts arrive "mediante el
 *    formulario público", which is false once author accounts are on. Only the
 *    exact seeded text is replaced; anything the editorial team wrote stays.
 *
 * Idempotent: running it twice changes nothing the second time.
 */
return new class extends Migration
{
    private const CORREO = 'revistadc@unasam.edu.pe';

    private const CORREOS_ERRONEOS = ['revista-dc@unasam.edu.pe'];

    private const INTRO_ANTERIOR = '<p>Los manuscritos se reciben mediante el formulario público. El equipo editorial verifica la documentación y responde por correo institucional.</p>';

    private const INTRO_NUEVA = '<p>Los manuscritos se reciben a través de este portal. El equipo editorial verifica la documentación y responde por correo institucional.</p>';

    public function up(): void
    {
        Revista::query()->withoutGlobalScopes()->each(function (Revista $revista): void {
            $cambios = [];

            if ($this->esDeLaRevista($revista->contacto_email)) {
                $cambios['contacto_email'] = self::CORREO;
            }

            if ($revista->introduccion_envios === self::INTRO_ANTERIOR) {
                $cambios['introduccion_envios'] = self::INTRO_NUEVA;
            }

            if ($cambios !== []) {
                $revista->forceFill($cambios)->save();
            }
        });

        RevistaContacto::query()->withoutGlobalScopes()->where('tipo', 'correo')->each(function (RevistaContacto $contacto): void {
            $correo = strtolower(trim((string) $contacto->email));

            if (in_array($correo, self::CORREOS_ERRONEOS, true)) {
                if ($contacto->visible) {
                    $contacto->forceFill(['visible' => false])->save();
                }

                return;
            }

            if ($correo === self::CORREO && $contacto->email !== self::CORREO) {
                $contacto->forceFill(['email' => self::CORREO])->save();
            }
        });
    }

    public function down(): void
    {
        // Data correction: nothing to undo.
    }

    private function esDeLaRevista(?string $correo): bool
    {
        $normalizado = strtolower(trim((string) $correo));

        return $correo !== self::CORREO
            && ($normalizado === self::CORREO || in_array($normalizado, self::CORREOS_ERRONEOS, true));
    }
};
