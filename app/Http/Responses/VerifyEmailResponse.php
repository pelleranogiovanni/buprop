<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;

class VerifyEmailResponse implements VerifyEmailResponseContract
{
    /**
     * Después de validar el correo, cada rol sigue su flujo: el interesado sin
     * preferencias va a cargarlas; el resto, a su panel.
     */
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return response()->json([], 204);
        }

        $user = $request->user();

        if ($user->hasRole('tenant')) {
            $route = $user->searchPreference()->exists() ? 'properties.index' : 'onboarding.preferences';

            return redirect()->to(route($route, absolute: false).'?verified=1');
        }

        return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
    }
}
