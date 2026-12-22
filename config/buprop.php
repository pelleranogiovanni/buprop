<?php

return [
    // Email de contacto que se muestra al usuario (cuenta desactivada, ayuda).
    'support_email' => env('BUPROP_SUPPORT_EMAIL', env('MAIL_FROM_ADDRESS', 'soporte@buprop.test')),

    // Registro de auditoría de cambios de rol y estado (HU-003 CA4). El DER del TFG
    // no tiene una tabla para esto, así que se guarda en un archivo JSON Lines.
    'audit_log_path' => env('BUPROP_AUDIT_LOG', storage_path('logs/audit.log')),

    // Contraseña de los usuarios de prueba. En producción es obligatoria (ver UserSeeder).
    'demo_password' => env('BUPROP_DEMO_PASSWORD'),
];
