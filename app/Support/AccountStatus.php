<?php

namespace App\Support;

class AccountStatus
{
    /**
     * Mensaje para cuentas desactivadas, con los pasos para reactivarla (HU-002 CA3).
     */
    public static function inactiveMessage(): string
    {
        return 'Tu cuenta está desactivada y no podés iniciar sesión. Para reactivarla, escribí a '
            .config('buprop.support_email').' desde el email con el que te registraste.';
    }
}
