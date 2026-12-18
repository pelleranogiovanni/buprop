<?php

return [
    // Email de contacto que se muestra al usuario (cuenta desactivada, ayuda).
    'support_email' => env('BUPROP_SUPPORT_EMAIL', env('MAIL_FROM_ADDRESS', 'soporte@buprop.test')),
];
