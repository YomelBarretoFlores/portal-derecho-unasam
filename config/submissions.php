<?php

return [
    'enabled' => (bool) env('SUBMISSIONS_ENABLED', false),
    'disk' => env('SUBMISSIONS_DISK', 'local'),
    'privacy_approved' => (bool) env('SUBMISSIONS_PRIVACY_APPROVED', false),
    'storage_persistent' => (bool) env('SUBMISSIONS_STORAGE_PERSISTENT', false),
    'manuscript_max_kb' => (int) env('SUBMISSIONS_MANUSCRIPT_MAX_KB', 15360),
    'attachment_max_kb' => (int) env('SUBMISSIONS_ATTACHMENT_MAX_KB', 10240),
    /*
     * Avisar al autor por correo cuando su manuscrito se mueve.
     *
     * Empieza apagado, como los demás interruptores de este fichero: encenderlo
     * en un servidor sin correo saliente no daría error —los mensajes se
     * escribirían en un fichero de registro— y el equipo editorial creería
     * durante meses que sus autores están enterados cuando no lo están.
     * BitacoraDeEnvios comprueba además que el «mailer» sea real.
     */
    'notify_authors' => (bool) env('SUBMISSIONS_NOTIFY_AUTHORS', false),

    'personal_email_domains' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('SUBMISSIONS_PERSONAL_EMAIL_DOMAINS', 'gmail.com,hotmail.com,outlook.com,yahoo.com,icloud.com,live.com')),
    ))),
];
