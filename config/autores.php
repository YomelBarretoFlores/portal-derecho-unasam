<?php

return [
    /*
     * Interruptor general de las cuentas de autor.
     *
     * Empieza en «no» a propósito, igual que los de config/submissions.php:
     * instalar esta versión no debe abrir por su cuenta un registro público en
     * un portal institucional. Se enciende cuando el equipo lo decide y el
     * servidor lo permite (ver CuentasDeAutorService).
     */
    'enabled' => (bool) env('AUTORES_ENABLED', false),

    /*
     * Exigir que el autor confirme su correo antes de poder enviar.
     *
     * Debe estar en «sí» en producción: sin verificación, cualquiera abre una
     * cuenta a nombre de un docente escribiendo su dirección. Existe como
     * variable únicamente para poder probar el circuito completo en un entorno
     * sin correo saliente, nunca para desactivarlo en el servidor real.
     */
    'require_verification' => (bool) env('AUTORES_REQUIRE_VERIFICATION', true),
];
